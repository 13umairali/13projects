package com.dahiinn.hotel

import android.content.Intent
import android.os.Bundle
import android.view.Gravity
import android.widget.Button
import android.widget.EditText
import android.widget.FrameLayout
import android.widget.LinearLayout
import android.widget.TextView
import androidx.appcompat.app.AppCompatActivity
import java.net.HttpURLConnection
import java.net.URL

class SetupActivity : AppCompatActivity() {

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_setup)

        val card = findViewById<LinearLayout>(R.id.card)
        if (resources.configuration.smallestScreenWidthDp >= 600) {
            val lp = card.layoutParams as FrameLayout.LayoutParams
            lp.width = (520 * resources.displayMetrics.density).toInt()
            lp.gravity = Gravity.CENTER
            card.layoutParams = lp
        }

        val field = findViewById<EditText>(R.id.server)
        val save = findViewById<Button>(R.id.save)
        val status = findViewById<TextView>(R.id.status)
        field.setText(Prefs.server(this))

        save.setOnClickListener {
            val address = Prefs.normalize(field.text.toString())
            if (address == null) {
                status.text = getString(R.string.setup_bad_address)
                return@setOnClickListener
            }
            save.isEnabled = false
            status.text = getString(R.string.setup_testing)
            Thread {
                var problem: String? = null
                try {
                    val c = URL("$address/login").openConnection() as HttpURLConnection
                    c.connectTimeout = 6000
                    c.readTimeout = 8000
                    c.requestMethod = "GET"
                    c.setRequestProperty("User-Agent", "DahiinnApp/9.2")
                    val code = c.responseCode
                    c.disconnect()
                    if (code >= 500) problem = "HTTP $code"
                } catch (e: Exception) {
                    problem = e.javaClass.simpleName + (e.message?.let { ": $it" } ?: "")
                }
                runOnUiThread {
                    save.isEnabled = true
                    if (problem != null) {
                        status.text = getString(R.string.setup_unreachable, problem)
                    } else {
                        Prefs.save(this, address)
                        startActivity(
                            Intent(this, MainActivity::class.java)
                                .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK)
                        )
                        finish()
                    }
                }
            }.start()
        }
    }
}
