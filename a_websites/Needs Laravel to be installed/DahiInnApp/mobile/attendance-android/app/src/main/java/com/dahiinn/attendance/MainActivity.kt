package com.dahiinn.attendance

import android.Manifest
import android.annotation.SuppressLint
import android.app.Activity
import android.content.Intent
import android.content.pm.PackageManager
import android.location.Location
import android.location.LocationListener
import android.location.LocationManager
import android.os.Build
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import android.os.SystemClock
import android.view.View
import android.widget.Button
import android.widget.ProgressBar
import android.widget.TextView
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import java.io.File

/** The one screen of the app: who you are, what today is, and one big button for the next selfie. */
class MainActivity : AppCompatActivity() {
    private lateinit var nameView: TextView
    private lateinit var info: TextView
    private lateinit var result: TextView
    private lateinit var action: Button
    private lateinit var busy: ProgressBar
    private var next: String = ""
    private val handler = Handler(Looper.getMainLooper())
    private var listener: LocationListener? = null

    private val permissions = registerForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) { grants ->
        if (grants[Manifest.permission.CAMERA] == true && (grants[Manifest.permission.ACCESS_FINE_LOCATION] == true || grants[Manifest.permission.ACCESS_COARSE_LOCATION] == true)) {
            openCamera()
        } else {
            result.text = getString(R.string.need_permissions)
        }
    }

    private val selfie = registerForActivityResult(ActivityResultContracts.StartActivityForResult()) { r ->
        if (r.resultCode == Activity.RESULT_OK) {
            findLocationThenSend()
        } else {
            setBusy(false)
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        if (!Prefs.linked(this)) {
            startActivity(Intent(this, PairActivity::class.java))
            finish()
            return
        }
        setContentView(R.layout.activity_main)
        nameView = findViewById(R.id.title)
        info = findViewById(R.id.info)
        result = findViewById(R.id.result)
        action = findViewById(R.id.action)
        busy = findViewById(R.id.busy)
        nameView.text = Prefs.staff(this)
        findViewById<TextView>(R.id.hotel).text = Prefs.hotel(this)
        action.setOnClickListener { startPunch() }
        findViewById<Button>(R.id.refresh).setOnClickListener { loadStatus() }
        findViewById<Button>(R.id.unlink).setOnClickListener { confirmUnlink() }
    }

    override fun onResume() {
        super.onResume()
        if (Prefs.linked(this)) loadStatus()
    }

    override fun onDestroy() {
        stopLocation()
        super.onDestroy()
    }

    private fun setBusy(on: Boolean) {
        busy.visibility = if (on) View.VISIBLE else View.GONE
        action.isEnabled = !on && next.isNotEmpty()
    }

    private fun loadStatus() {
        setBusy(true)
        info.text = getString(R.string.loading)
        val server = Prefs.server(this)
        val token = Prefs.token(this)
        Thread {
            val r = Api.post(server, "status", token, emptyMap())
            runOnUiThread {
                if (r.status == 401 || r.status == 403) {
                    next = ""
                    info.text = r.error
                    result.text = ""
                    action.visibility = View.GONE
                    setBusy(false)
                    return@runOnUiThread
                }
                if (!r.ok) {
                    next = ""
                    info.text = if (r.status == 0) getString(R.string.pair_unreachable) else r.error
                    action.visibility = View.GONE
                    setBusy(false)
                    return@runOnUiThread
                }
                showStatus(r.json)
            }
        }.start()
    }

    private fun showStatus(j: org.json.JSONObject) {
        next = j.optString("next", "")
        info.text = j.optString("date") + "  " + j.optString("time") + "\n" + j.optString("plan") + "\n\n" + j.optString("message")
        if (!j.optBoolean("has_place", true)) info.text = info.text.toString() + "\n\n" + getString(R.string.no_place)
        action.visibility = if (next.isEmpty()) View.GONE else View.VISIBLE
        action.text = if (next == "out") getString(R.string.check_out) else getString(R.string.check_in)
        setBusy(false)
    }

    private fun startPunch() {
        val need = ArrayList<String>()
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.CAMERA) != PackageManager.PERMISSION_GRANTED) need.add(Manifest.permission.CAMERA)
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            need.add(Manifest.permission.ACCESS_FINE_LOCATION)
            need.add(Manifest.permission.ACCESS_COARSE_LOCATION)
        }
        result.text = ""
        if (need.isEmpty()) openCamera() else permissions.launch(need.toTypedArray())
    }

    private fun openCamera() {
        setBusy(true)
        selfie.launch(Intent(this, SelfieActivity::class.java))
    }

    /** Waits up to 25 seconds for the best GPS fix, then sends the selfie with it. A fake (mock) location is reported to the server, which refuses it. */
    @SuppressLint("MissingPermission")
    private fun findLocationThenSend() {
        setBusy(true)
        result.text = getString(R.string.finding_location)
        val lm = getSystemService(LOCATION_SERVICE) as LocationManager
        val providers = listOf(LocationManager.GPS_PROVIDER, LocationManager.NETWORK_PROVIDER).filter { try { lm.isProviderEnabled(it) } catch (e: Exception) { false } }
        if (providers.isEmpty()) {
            result.text = getString(R.string.location_off)
            setBusy(false)
            return
        }
        var best: Location? = null
        var done = false
        fun complete() {
            if (done) return
            done = true
            stopLocation()
            val b = best
            if (b == null) {
                result.text = getString(R.string.no_fix)
                setBusy(false)
            } else {
                send(b)
            }
        }
        val l = object : LocationListener {
            override fun onLocationChanged(loc: Location) {
                val ageMs = (SystemClock.elapsedRealtimeNanos() - loc.elapsedRealtimeNanos) / 1000000
                if (ageMs > 30000) return
                val cur = best
                if (cur == null || loc.accuracy < cur.accuracy) best = loc
                if (loc.hasAccuracy() && loc.accuracy <= 30f) complete()
            }

            @Deprecated("Required on older Android versions")
            override fun onStatusChanged(provider: String?, status: Int, extras: Bundle?) {
            }

            override fun onProviderEnabled(provider: String) {
            }

            override fun onProviderDisabled(provider: String) {
            }
        }
        listener = l
        try {
            for (p in providers) lm.requestLocationUpdates(p, 1000L, 0f, l, Looper.getMainLooper())
        } catch (e: Exception) {
            result.text = getString(R.string.no_fix)
            setBusy(false)
            return
        }
        handler.postDelayed({ complete() }, 25000L)
    }

    private fun stopLocation() {
        handler.removeCallbacksAndMessages(null)
        val l = listener ?: return
        try {
            (getSystemService(LOCATION_SERVICE) as LocationManager).removeUpdates(l)
        } catch (e: Exception) {
        }
        listener = null
    }

    private fun isMock(l: Location): Boolean {
        return if (Build.VERSION.SDK_INT >= 31) l.isMock else @Suppress("DEPRECATION") l.isFromMockProvider
    }

    private fun send(loc: Location) {
        result.text = getString(R.string.sending)
        val photo = File(cacheDir, "selfie.jpg")
        val bytes = try { photo.readBytes() } catch (e: Exception) { ByteArray(0) }
        val fields = mapOf(
            "kind" to next,
            "lat" to loc.latitude.toString(),
            "lng" to loc.longitude.toString(),
            "accuracy" to loc.accuracy.toString(),
            "mock" to (if (isMock(loc)) "1" else "0")
        )
        val server = Prefs.server(this)
        val token = Prefs.token(this)
        Thread {
            val r = Api.post(server, "punch", token, fields, "selfie", bytes)
            photo.delete()
            runOnUiThread {
                if (r.ok) {
                    result.text = r.json.optString("message")
                    showStatus(r.json)
                } else {
                    result.text = if (r.status == 0) getString(R.string.pair_unreachable) else r.error
                    setBusy(false)
                }
            }
        }.start()
    }

    private fun confirmUnlink() {
        AlertDialog.Builder(this)
            .setMessage(R.string.unlink_ask)
            .setPositiveButton(R.string.unlink_yes) { _, _ ->
                val server = Prefs.server(this)
                val token = Prefs.token(this)
                Thread {
                    Api.post(server, "unpair", token, emptyMap())
                    runOnUiThread {
                        Prefs.clear(this)
                        startActivity(Intent(this, PairActivity::class.java))
                        finish()
                    }
                }.start()
            }
            .setNegativeButton(R.string.cancel, null)
            .show()
    }
}
