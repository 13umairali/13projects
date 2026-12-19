package com.dahiinn.attendance

import android.content.Intent
import android.os.Build
import android.os.Bundle
import android.view.View
import android.widget.Button
import android.widget.CheckBox
import android.widget.EditText
import android.widget.TextView
import androidx.appcompat.app.AppCompatActivity

/** First screen: the server address and the one-time code from HR. */
class PairActivity : AppCompatActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_pair)
        val server = findViewById<EditText>(R.id.server)
        val code = findViewById<EditText>(R.id.code)
        val consent = findViewById<CheckBox>(R.id.consent)
        val msg = findViewById<TextView>(R.id.message)
        val go = findViewById<Button>(R.id.link)
        server.setText(Prefs.server(this))

        go.setOnClickListener {
            val address = Api.normalize(server.text.toString())
            if (address == null) {
                msg.text = getString(R.string.pair_bad_address)
                return@setOnClickListener
            }
            if (code.text.toString().trim().length < 8) {
                msg.text = getString(R.string.pair_bad_code)
                return@setOnClickListener
            }
            if (!consent.isChecked) {
                msg.text = getString(R.string.pair_need_consent)
                return@setOnClickListener
            }
            go.isEnabled = false
            msg.text = getString(R.string.pair_working)
            val fields = mapOf("code" to code.text.toString().trim(), "label" to (Build.MANUFACTURER + " " + Build.MODEL), "consent" to "1")
            Thread {
                val r = Api.post(address, "pair", "", fields)
                runOnUiThread {
                    go.isEnabled = true
                    if (r.ok) {
                        Prefs.save(this, address, r.json.optString("token"), r.json.optString("staff"), r.json.optString("hotel"))
                        startActivity(Intent(this, MainActivity::class.java).addFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP))
                        finish()
                    } else {
                        msg.text = if (r.status == 0) getString(R.string.pair_unreachable) else r.error
                    }
                }
            }.start()
        }
        findViewById<View>(R.id.root).requestFocus()
    }
}
