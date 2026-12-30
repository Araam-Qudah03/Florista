package com.baianati.florista.dashboard

import android.content.ActivityNotFoundException
import android.content.ContentValues
import android.content.Intent
import android.net.Uri
import android.os.Build
import android.provider.MediaStore
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import kotlin.concurrent.thread

class MainActivity : FlutterActivity() {
    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "florista/files").setMethodCallHandler { call, result ->
            if (call.method != "saveToDownloads") return@setMethodCallHandler result.notImplemented()
            // Before Android 10 the shared folder needs a storage permission, so the app shares the file instead
            if (Build.VERSION.SDK_INT < Build.VERSION_CODES.Q) return@setMethodCallHandler result.success(false)

            val type = call.argument<String>("type")!!
            thread {
                try {
                    val file = saveToDownloads(call.argument<String>("name")!!, type, call.argument<ByteArray>("bytes")!!)
                    runOnUiThread {
                        open(file, type)
                        result.success(true)
                    }
                } catch (e: Exception) {
                    runOnUiThread { result.error("save_failed", e.message, null) }
                }
            }
        }
    }

    /** Android's own download folder; no permission is needed for a file the app makes itself. */
    private fun saveToDownloads(name: String, type: String, bytes: ByteArray): Uri {
        val values = ContentValues().apply {
            put(MediaStore.Downloads.DISPLAY_NAME, name)
            put(MediaStore.Downloads.MIME_TYPE, type)
            put(MediaStore.Downloads.IS_PENDING, 1)
        }
        val uri = contentResolver.insert(MediaStore.Downloads.EXTERNAL_CONTENT_URI, values) ?: error("no download folder")
        contentResolver.openOutputStream(uri).use { it!!.write(bytes) }
        contentResolver.update(uri, ContentValues().apply { put(MediaStore.Downloads.IS_PENDING, 0) }, null, null)

        return uri
    }

    private fun open(file: Uri, type: String) {
        try {
            startActivity(Intent(Intent.ACTION_VIEW).setDataAndType(file, type).addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION))
        } catch (_: ActivityNotFoundException) {
            // Saved all the same; the phone has no app for this kind of file
        }
    }
}
