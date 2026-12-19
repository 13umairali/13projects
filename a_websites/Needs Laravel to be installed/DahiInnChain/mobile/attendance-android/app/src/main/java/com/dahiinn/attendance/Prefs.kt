package com.dahiinn.attendance

import android.content.Context

/** What the phone remembers: the server address and the secret key that HR's code was traded for. Nothing else. */
object Prefs {
    private const val FILE = "attendance"

    private fun p(c: Context) = c.getSharedPreferences(FILE, Context.MODE_PRIVATE)

    fun server(c: Context): String = p(c).getString("server", "") ?: ""
    fun token(c: Context): String = p(c).getString("token", "") ?: ""
    fun staff(c: Context): String = p(c).getString("staff", "") ?: ""
    fun hotel(c: Context): String = p(c).getString("hotel", "") ?: ""

    fun linked(c: Context): Boolean = server(c).isNotEmpty() && token(c).isNotEmpty()

    fun save(c: Context, server: String, token: String, staff: String, hotel: String) {
        p(c).edit().putString("server", server).putString("token", token).putString("staff", staff).putString("hotel", hotel).apply()
    }

    fun clear(c: Context) {
        p(c).edit().clear().apply()
    }
}
