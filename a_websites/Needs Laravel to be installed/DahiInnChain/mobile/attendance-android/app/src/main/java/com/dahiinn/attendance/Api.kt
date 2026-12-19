package com.dahiinn.attendance

import org.json.JSONObject
import java.io.ByteArrayOutputStream
import java.io.DataOutputStream
import java.net.HttpURLConnection
import java.net.URL
import java.util.UUID

/** One answer from the server: the HTTP status and the JSON body (empty when the body could not be read). */
class Reply(val status: Int, val json: JSONObject) {
    val ok: Boolean get() = status in 200..299 && json.optBoolean("ok", false)
    val error: String get() = json.optString("error", "The server did not answer. Check the Internet and the server address.")
}

object Api {
    private const val BASE = "/api/attendance/"

    private fun privateHost(host: String): Boolean {
        val h = host.lowercase()
        if (h == "localhost" || h.endsWith(".local") || h.startsWith("10.") || h.startsWith("192.168.") || h.startsWith("127.")) return true
        if (h.startsWith("172.")) {
            val second = h.split(".").getOrNull(1)?.toIntOrNull() ?: return false
            return second in 16..31
        }
        return false
    }

    /** Turns what a person typed into an address the app may use. Hotels on the open Internet must use https. Returns null when it is not acceptable. */
    fun normalize(input: String): String? {
        var s = input.trim().trimEnd('/')
        if (s.isEmpty() || s.any { it.isWhitespace() || it == '"' || it == '<' || it == '>' }) return null
        val hasScheme = s.startsWith("http://", true) || s.startsWith("https://", true)
        val bare = if (hasScheme) s.substringAfter("://") else s
        val host = bare.substringBefore("/").substringBefore(":")
        if (host.isEmpty() || !host.all { it.isLetterOrDigit() || it == '.' || it == '-' }) return null
        val scheme = if (hasScheme) s.substringBefore("://").lowercase() else if (privateHost(host)) "http" else "https"
        if (scheme == "http" && !privateHost(host)) return null
        s = scheme + "://" + bare
        return s
    }

    fun post(server: String, name: String, token: String, fields: Map<String, String>, fileField: String? = null, file: ByteArray? = null): Reply {
        return try {
            val conn = URL(server + BASE + name).openConnection() as HttpURLConnection
            conn.requestMethod = "POST"
            conn.connectTimeout = 20000
            conn.readTimeout = 60000
            conn.doOutput = true
            conn.setRequestProperty("Accept", "application/json")
            if (token.isNotEmpty()) conn.setRequestProperty("Authorization", "Bearer " + token)
            val boundary = "----att" + UUID.randomUUID().toString().replace("-", "")
            conn.setRequestProperty("Content-Type", "multipart/form-data; boundary=" + boundary)
            val body = ByteArrayOutputStream()
            val out = DataOutputStream(body)
            for ((k, v) in fields) {
                out.writeBytes("--" + boundary + "\r\n")
                out.writeBytes("Content-Disposition: form-data; name=\"" + k + "\"\r\n\r\n")
                out.write(v.toByteArray(Charsets.UTF_8))
                out.writeBytes("\r\n")
            }
            if (fileField != null && file != null) {
                out.writeBytes("--" + boundary + "\r\n")
                out.writeBytes("Content-Disposition: form-data; name=\"" + fileField + "\"; filename=\"selfie.jpg\"\r\n")
                out.writeBytes("Content-Type: image/jpeg\r\n\r\n")
                out.write(file)
                out.writeBytes("\r\n")
            }
            out.writeBytes("--" + boundary + "--\r\n")
            out.flush()
            conn.setFixedLengthStreamingMode(body.size())
            conn.outputStream.use { it.write(body.toByteArray()) }
            val status = conn.responseCode
            val stream = if (status >= 400) conn.errorStream else conn.inputStream
            val text = stream?.bufferedReader()?.use { it.readText() } ?: ""
            val json = try { JSONObject(text) } catch (e: Exception) { JSONObject() }
            Reply(status, json)
        } catch (e: Exception) {
            Reply(0, JSONObject())
        }
    }
}
