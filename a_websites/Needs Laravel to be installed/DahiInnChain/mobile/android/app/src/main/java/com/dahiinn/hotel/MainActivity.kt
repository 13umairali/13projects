package com.dahiinn.hotel

import android.Manifest
import android.annotation.SuppressLint
import android.app.Dialog
import android.app.DownloadManager
import android.content.ContentValues
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.os.Environment
import android.os.Message
import android.print.PrintAttributes
import android.print.PrintManager
import android.provider.MediaStore
import android.util.Base64
import android.view.KeyEvent
import android.view.View
import android.view.ViewGroup
import android.view.WindowManager
import android.webkit.CookieManager
import android.webkit.JavascriptInterface
import android.webkit.ValueCallback
import android.webkit.URLUtil
import android.webkit.WebChromeClient
import android.webkit.WebResourceError
import android.webkit.WebResourceRequest
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.Button
import android.widget.LinearLayout
import android.widget.ProgressBar
import android.widget.Toast
import androidx.activity.OnBackPressedCallback
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import androidx.core.view.WindowCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.WindowInsetsControllerCompat
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout
import androidx.webkit.WebViewCompat
import androidx.webkit.WebViewFeature
import java.io.File
import java.io.FileOutputStream

class MainActivity : AppCompatActivity() {

    private lateinit var web: WebView
    private lateinit var swipe: SwipeRefreshLayout
    private lateinit var bar: ProgressBar
    private var server = ""
    private var popup: WebView? = null
    private var popupDialog: Dialog? = null
    private var fileCallback: ValueCallback<Array<Uri>>? = null
    private var pendingSave: (() -> Unit)? = null

    private val chooser = registerForActivityResult(ActivityResultContracts.StartActivityForResult()) { r ->
        val cb = fileCallback
        fileCallback = null
        cb?.onReceiveValue(WebChromeClient.FileChooserParams.parseResult(r.resultCode, r.data))
    }

    private val storagePermission = registerForActivityResult(ActivityResultContracts.RequestPermission()) { ok ->
        val job = pendingSave
        pendingSave = null
        if (ok) job?.invoke() else toast(getString(R.string.no_storage))
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        server = Prefs.server(this)
        if (server.isEmpty()) {
            startActivity(Intent(this, SetupActivity::class.java))
            finish()
            return
        }
        setContentView(R.layout.activity_main)
        web = findViewById(R.id.web)
        swipe = findViewById(R.id.swipe)
        bar = findViewById(R.id.bar)

        setupWeb(web, false)
        swipe.setOnRefreshListener { web.reload() }
        swipe.setOnChildScrollUpCallback(SwipeRefreshLayout.OnChildScrollUpCallback { _, _ -> web.scrollY > 0 })

        onBackPressedDispatcher.addCallback(this, object : OnBackPressedCallback(true) {
            override fun handleOnBackPressed() {
                if (web.canGoBack()) web.goBack() else finish()
            }
        })

        if (savedInstanceState == null || web.restoreState(savedInstanceState) == null) {
            web.loadUrl("$server/")
        }
    }

    override fun onSaveInstanceState(outState: Bundle) {
        super.onSaveInstanceState(outState)
        if (::web.isInitialized) web.saveState(outState)
    }

    override fun onPause() {
        super.onPause()
        CookieManager.getInstance().flush()
    }

    override fun onDestroy() {
        closePopup()
        if (::web.isInitialized) web.destroy()
        super.onDestroy()
    }

    // ------------------------------------------------------------------ tablets (9.2)

    private var manualFull = false

    private fun isTablet(): Boolean = resources.configuration.smallestScreenWidthDp >= 600

    /** Screens that stay on all day (kitchen display, order-ready board, camera wall) keep the tablet awake; the two boards also hide the system bars. */
    private fun applyPageMode(url: String?) {
        val path = (if (url == null) "" else Uri.parse(url).path ?: "").trimEnd('/')
        val boards = path == "/kitchen/display" || path == "/kitchen/drive-through/board"
        val awake = boards || path == "/security/cameras"
        if (awake) window.addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON) else window.clearFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON)
        setImmersive(manualFull || (boards && isTablet()))
    }

    private fun setImmersive(on: Boolean) {
        val c = WindowCompat.getInsetsController(window, window.decorView)
        if (on) {
            c.systemBarsBehavior = WindowInsetsControllerCompat.BEHAVIOR_SHOW_TRANSIENT_BARS_BY_SWIPE
            c.hide(WindowInsetsCompat.Type.systemBars())
        } else {
            c.show(WindowInsetsCompat.Type.systemBars())
        }
    }

    /** Keyboard shortcuts for tablets with a keyboard: F5 or Ctrl+R reload, Alt+Left and Alt+Right back and forward, Ctrl+P print, F11 full screen, Esc closes the pop-up. */
    override fun dispatchKeyEvent(event: KeyEvent): Boolean {
        if (event.action == KeyEvent.ACTION_DOWN && ::web.isInitialized) {
            val ctrl = event.isCtrlPressed
            val alt = event.isAltPressed
            val key = event.keyCode
            if (key == KeyEvent.KEYCODE_F5 || (ctrl && key == KeyEvent.KEYCODE_R)) {
                web.reload()
                return true
            }
            if (alt && key == KeyEvent.KEYCODE_DPAD_LEFT) {
                if (web.canGoBack()) web.goBack()
                return true
            }
            if (alt && key == KeyEvent.KEYCODE_DPAD_RIGHT) {
                if (web.canGoForward()) web.goForward()
                return true
            }
            if (ctrl && key == KeyEvent.KEYCODE_P) {
                printView(popup ?: web)
                return true
            }
            if (key == KeyEvent.KEYCODE_F11) {
                manualFull = !manualFull
                setImmersive(manualFull)
                return true
            }
            if (key == KeyEvent.KEYCODE_ESCAPE && popup != null) {
                closePopup()
                return true
            }
        }
        return super.dispatchKeyEvent(event)
    }

    // ------------------------------------------------------------------ web view

    @SuppressLint("SetJavaScriptEnabled")
    private fun setupWeb(w: WebView, isPopup: Boolean) {
        val s = w.settings
        s.javaScriptEnabled = true
        s.domStorageEnabled = true
        s.useWideViewPort = true
        s.loadWithOverviewMode = true
        s.setSupportZoom(true)
        s.builtInZoomControls = true
        s.displayZoomControls = false
        s.mediaPlaybackRequiresUserGesture = true
        s.allowFileAccess = false
        s.setSupportMultipleWindows(true)
        s.javaScriptCanOpenWindowsAutomatically = true
        s.cacheMode = WebSettings.LOAD_DEFAULT
        s.userAgentString = s.userAgentString + " DahiinnApp/9.2" + (if (isTablet()) " DahiinnTablet" else "")

        CookieManager.getInstance().setAcceptCookie(true)
        CookieManager.getInstance().setAcceptThirdPartyCookies(w, false)

        w.addJavascriptInterface(Bridge(w), "Dahiinn")
        if (WebViewFeature.isFeatureSupported(WebViewFeature.DOCUMENT_START_SCRIPT)) {
            WebViewCompat.addDocumentStartJavaScript(w, INJECT, setOf("*"))
        }

        w.setDownloadListener { url, userAgent, contentDisposition, mimeType, _ ->
            when {
                url.startsWith("blob:") -> w.evaluateJavascript(blobScript(url), null)
                url.startsWith("data:") -> saveDataUrl(url, URLUtil.guessFileName(url, contentDisposition, mimeType))
                else -> startDownload(url, userAgent, contentDisposition, mimeType)
            }
        }

        w.webViewClient = object : WebViewClient() {
            override fun shouldOverrideUrlLoading(view: WebView, request: WebResourceRequest): Boolean {
                val u = request.url
                val scheme = u.scheme ?: return false
                if (scheme == "about" || scheme == "blob" || scheme == "data" || scheme == "javascript") return false
                if (u.toString().startsWith("file:///android_asset/")) return false
                if ((scheme == "http" || scheme == "https") && sameServer(u)) return false
                openOutside(u)
                return true
            }

            override fun onPageFinished(view: WebView, url: String?) {
                if (!isPopup) {
                    swipe.isRefreshing = false
                    bar.visibility = View.GONE
                }
                if (!isPopup) applyPageMode(url)
                view.evaluateJavascript(INJECT, null)
                CookieManager.getInstance().flush()
            }

            override fun onReceivedError(view: WebView, request: WebResourceRequest, error: WebResourceError) {
                if (request.isForMainFrame && !isPopup) {
                    swipe.isRefreshing = false
                    view.loadUrl("file:///android_asset/offline.html")
                }
            }
        }

        w.webChromeClient = object : WebChromeClient() {
            override fun onProgressChanged(view: WebView, newProgress: Int) {
                if (!isPopup) {
                    bar.progress = newProgress
                    bar.visibility = if (newProgress in 1..99) View.VISIBLE else View.GONE
                }
            }

            override fun onShowFileChooser(
                view: WebView,
                callback: ValueCallback<Array<Uri>>,
                params: FileChooserParams
            ): Boolean {
                fileCallback?.onReceiveValue(null)
                fileCallback = callback
                try {
                    chooser.launch(params.createIntent())
                } catch (e: Exception) {
                    fileCallback = null
                    callback.onReceiveValue(null)
                }
                return true
            }

            override fun onCreateWindow(
                view: WebView,
                isDialog: Boolean,
                isUserGesture: Boolean,
                resultMsg: Message
            ): Boolean {
                val pop = WebView(this@MainActivity)
                setupWeb(pop, true)
                showPopup(pop)
                val transport = resultMsg.obj as WebView.WebViewTransport
                transport.webView = pop
                resultMsg.sendToTarget()
                return true
            }

            override fun onCloseWindow(window: WebView?) {
                closePopup()
            }
        }
    }

    private fun sameServer(u: Uri): Boolean {
        val s = Uri.parse(server)
        return u.host.equals(s.host, true) && u.port == s.port
    }

    private fun openOutside(u: Uri) {
        try {
            startActivity(Intent(Intent.ACTION_VIEW, u))
        } catch (e: Exception) {
            toast(getString(R.string.no_app))
        }
    }

    private fun toast(message: String) {
        Toast.makeText(this, message, Toast.LENGTH_LONG).show()
    }

    // ------------------------------------------------------------------ pop-up window (print preview and similar)

    private fun showPopup(pop: WebView) {
        closePopup()
        val d = Dialog(this, android.R.style.Theme_DeviceDefault_Light_NoActionBar)
        val root = LinearLayout(this)
        root.orientation = LinearLayout.VERTICAL

        val row = LinearLayout(this)
        row.orientation = LinearLayout.HORIZONTAL
        val close = Button(this)
        close.text = getString(R.string.close)
        close.setOnClickListener { closePopup() }
        val print = Button(this)
        print.text = getString(R.string.print)
        print.setOnClickListener { printView(pop) }
        row.addView(close)
        row.addView(print)

        root.addView(row)
        root.addView(pop, LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, 0, 1f))
        d.setContentView(root)
        d.setOnDismissListener {
            pop.stopLoading()
            pop.destroy()
            if (popup === pop) {
                popup = null
                popupDialog = null
            }
        }
        popup = pop
        popupDialog = d
        d.show()
        if (isTablet()) {
            val wide = minOf(resources.displayMetrics.widthPixels, (960 * resources.displayMetrics.density).toInt())
            d.window?.setLayout(wide, ViewGroup.LayoutParams.MATCH_PARENT)
        }
    }

    private fun closePopup() {
        popupDialog?.dismiss()
    }

    private fun printView(v: WebView) {
        val pm = getSystemService(Context.PRINT_SERVICE) as PrintManager
        val name = getString(R.string.app_name) + " document"
        pm.print(name, v.createPrintDocumentAdapter(name), PrintAttributes.Builder().build())
    }

    // ------------------------------------------------------------------ downloads

    private fun startDownload(url: String, userAgent: String?, contentDisposition: String?, mimeType: String?) {
        val job: () -> Unit = {
            try {
                val name = URLUtil.guessFileName(url, contentDisposition, mimeType)
                val req = DownloadManager.Request(Uri.parse(url))
                if (!mimeType.isNullOrEmpty()) req.setMimeType(mimeType)
                CookieManager.getInstance().getCookie(url)?.let { req.addRequestHeader("Cookie", it) }
                if (userAgent != null) req.addRequestHeader("User-Agent", userAgent)
                req.setTitle(name)
                req.setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                req.setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, name)
                (getSystemService(Context.DOWNLOAD_SERVICE) as DownloadManager).enqueue(req)
                toast(getString(R.string.downloading, name))
            } catch (e: Exception) {
                toast(getString(R.string.save_failed))
            }
        }
        runWithStorage(job)
    }

    private fun runWithStorage(job: () -> Unit) {
        if (Build.VERSION.SDK_INT < 29 &&
            ContextCompat.checkSelfPermission(this, Manifest.permission.WRITE_EXTERNAL_STORAGE) != PackageManager.PERMISSION_GRANTED
        ) {
            pendingSave = job
            storagePermission.launch(Manifest.permission.WRITE_EXTERNAL_STORAGE)
        } else {
            job()
        }
    }

    private fun blobScript(url: String): String {
        val u = url.replace("\\", "\\\\").replace("'", "\\'")
        return "(function(){var n=window.__dahName||'download';var x=new XMLHttpRequest();" +
            "x.open('GET','" + u + "',true);x.responseType='blob';" +
            "x.onload=function(){var r=new FileReader();r.onloadend=function(){Dahiinn.saveBlob(r.result,n);};" +
            "r.readAsDataURL(x.response);};x.send();})();"
    }

    private fun saveDataUrl(dataUrl: String, name: String) {
        val i = dataUrl.indexOf(",")
        if (i < 0) {
            toast(getString(R.string.save_failed))
            return
        }
        val head = dataUrl.substring(0, i)
        val mime = head.removePrefix("data:").substringBefore(";").ifEmpty { "application/octet-stream" }
        val bytes = try {
            Base64.decode(dataUrl.substring(i + 1), Base64.DEFAULT)
        } catch (e: Exception) {
            toast(getString(R.string.save_failed))
            return
        }
        val clean = name.replace(Regex("[^A-Za-z0-9._ -]"), "_").ifEmpty { "dahiinn-download" }
        runWithStorage { writeToDownloads(clean, mime, bytes) }
    }

    private fun writeToDownloads(name: String, mime: String, bytes: ByteArray) {
        try {
            if (Build.VERSION.SDK_INT >= 29) {
                val values = ContentValues()
                values.put(MediaStore.Downloads.DISPLAY_NAME, name)
                values.put(MediaStore.Downloads.MIME_TYPE, mime)
                values.put(MediaStore.Downloads.RELATIVE_PATH, Environment.DIRECTORY_DOWNLOADS)
                val uri = contentResolver.insert(MediaStore.Downloads.EXTERNAL_CONTENT_URI, values)
                    ?: throw IllegalStateException("no uri")
                contentResolver.openOutputStream(uri)?.use { it.write(bytes) }
            } else {
                val dir = Environment.getExternalStoragePublicDirectory(Environment.DIRECTORY_DOWNLOADS)
                dir.mkdirs()
                FileOutputStream(File(dir, name)).use { it.write(bytes) }
            }
            toast(getString(R.string.saved_to_downloads, name))
        } catch (e: Exception) {
            toast(getString(R.string.save_failed))
        }
    }

    // ------------------------------------------------------------------ bridge to the pages

    inner class Bridge(private val view: WebView) {
        @JavascriptInterface
        fun print() {
            runOnUiThread { printView(view) }
        }

        @JavascriptInterface
        fun retry() {
            runOnUiThread { web.loadUrl("$server/") }
        }

        @JavascriptInterface
        fun settings() {
            runOnUiThread { startActivity(Intent(this@MainActivity, SetupActivity::class.java)) }
        }

        @JavascriptInterface
        fun server(): String = this@MainActivity.server

        @JavascriptInterface
        fun saveBlob(data: String, name: String) {
            runOnUiThread { saveDataUrl(data, name) }
        }
    }

    companion object {
        private const val INJECT = "(function(){if(window.__dahInjected){return;}window.__dahInjected=true;" +
            "window.print=function(){try{Dahiinn.print();}catch(e){}};" +
            "var oc=HTMLAnchorElement.prototype.click;" +
            "HTMLAnchorElement.prototype.click=function(){if(this.download){window.__dahName=this.download;}return oc.apply(this,arguments);};" +
            "document.addEventListener('click',function(e){var a=(e.target&&e.target.closest)?e.target.closest('a[download]'):null;" +
            "if(a){window.__dahName=a.getAttribute('download');}},true);})();"
    }
}
