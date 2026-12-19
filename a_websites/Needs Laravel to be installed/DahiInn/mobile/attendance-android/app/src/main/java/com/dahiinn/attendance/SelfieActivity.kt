package com.dahiinn.attendance

import android.app.Activity
import android.graphics.Bitmap
import android.graphics.BitmapFactory
import android.graphics.Matrix
import android.media.ExifInterface
import android.os.Bundle
import android.widget.Button
import android.widget.TextView
import androidx.appcompat.app.AppCompatActivity
import androidx.camera.core.CameraSelector
import androidx.camera.core.ImageCapture
import androidx.camera.core.ImageCaptureException
import androidx.camera.core.Preview
import androidx.camera.lifecycle.ProcessCameraProvider
import androidx.camera.view.PreviewView
import androidx.core.content.ContextCompat
import java.io.File
import java.io.FileOutputStream

/** A LIVE selfie from the front camera. There is no way to pick a photo from the gallery. The result is the file name "selfie.jpg" in the app's private cache. */
class SelfieActivity : AppCompatActivity() {
    private var capture: ImageCapture? = null

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_selfie)
        val preview = findViewById<PreviewView>(R.id.preview)
        val hint = findViewById<TextView>(R.id.hint)
        val shoot = findViewById<Button>(R.id.shoot)
        val cancel = findViewById<Button>(R.id.cancel)
        cancel.setOnClickListener {
            setResult(Activity.RESULT_CANCELED)
            finish()
        }

        val future = ProcessCameraProvider.getInstance(this)
        future.addListener({
            try {
                val provider = future.get()
                val p = Preview.Builder().build()
                p.setSurfaceProvider(preview.surfaceProvider)
                val ic = ImageCapture.Builder().setCaptureMode(ImageCapture.CAPTURE_MODE_MINIMIZE_LATENCY).build()
                provider.unbindAll()
                provider.bindToLifecycle(this, CameraSelector.DEFAULT_FRONT_CAMERA, p, ic)
                capture = ic
            } catch (e: Exception) {
                hint.text = getString(R.string.selfie_no_camera)
                shoot.isEnabled = false
            }
        }, ContextCompat.getMainExecutor(this))

        shoot.setOnClickListener {
            val ic = capture ?: return@setOnClickListener
            shoot.isEnabled = false
            val raw = File(cacheDir, "selfie_raw.jpg")
            val opts = ImageCapture.OutputFileOptions.Builder(raw).build()
            ic.takePicture(opts, ContextCompat.getMainExecutor(this), object : ImageCapture.OnImageSavedCallback {
                override fun onImageSaved(output: ImageCapture.OutputFileResults) {
                    if (finishPhoto(raw)) {
                        setResult(Activity.RESULT_OK)
                        finish()
                    } else {
                        hint.text = getString(R.string.selfie_failed)
                        shoot.isEnabled = true
                    }
                }

                override fun onError(exception: ImageCaptureException) {
                    hint.text = getString(R.string.selfie_failed)
                    shoot.isEnabled = true
                }
            })
        }
    }

    /** Turns the camera file upright, shrinks it to 720 pixels on the long side and saves a plain JPEG. */
    private fun finishPhoto(raw: File): Boolean {
        return try {
            val bounds = BitmapFactory.Options().apply { inJustDecodeBounds = true }
            BitmapFactory.decodeFile(raw.absolutePath, bounds)
            var sample = 1
            while (maxOf(bounds.outWidth, bounds.outHeight) / (sample * 2) >= 720) sample *= 2
            val opts = BitmapFactory.Options().apply { inSampleSize = sample }
            val bmp = BitmapFactory.decodeFile(raw.absolutePath, opts) ?: return false
            val orientation = ExifInterface(raw.absolutePath).getAttributeInt(ExifInterface.TAG_ORIENTATION, ExifInterface.ORIENTATION_NORMAL)
            val m = Matrix()
            when (orientation) {
                ExifInterface.ORIENTATION_ROTATE_90 -> m.postRotate(90f)
                ExifInterface.ORIENTATION_ROTATE_180 -> m.postRotate(180f)
                ExifInterface.ORIENTATION_ROTATE_270 -> m.postRotate(270f)
            }
            val upright: Bitmap = Bitmap.createBitmap(bmp, 0, 0, bmp.width, bmp.height, m, true)
            FileOutputStream(File(cacheDir, "selfie.jpg")).use { upright.compress(Bitmap.CompressFormat.JPEG, 80, it) }
            raw.delete()
            true
        } catch (e: Exception) {
            false
        }
    }
}
