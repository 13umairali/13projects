package com.dahiinn.hotel

import android.content.Context
import android.net.Uri

object Prefs {
    private const val FILE = "dahiinn"
    private const val KEY = "server"

    fun server(c: Context): String =
        c.getSharedPreferences(FILE, Context.MODE_PRIVATE).getString(KEY, "") ?: ""

    fun save(c: Context, value: String) {
        c.getSharedPreferences(FILE, Context.MODE_PRIVATE).edit().putString(KEY, value).apply()
    }

    /** Turns what the person typed into a clean address like http://192.168.1.20:8000, or null when it is not usable. */
    fun normalize(raw: String): String? {
        var s = raw.trim()
        if (s.isEmpty() || s.contains(" ")) return null
        if (!s.startsWith("http://", true) && !s.startsWith("https://", true)) {
            val local = Regex("^[0-9.]+(:[0-9]+)?(/.*)?$").matches(s) ||
                s.startsWith("localhost", true) || s.contains(".test")
            s = (if (local) "http://" else "https://") + s
        }
        while (s.endsWith("/")) s = s.dropLast(1)
        val host = Uri.parse(s).host
        if (host.isNullOrEmpty()) return null
        return s
    }
}
