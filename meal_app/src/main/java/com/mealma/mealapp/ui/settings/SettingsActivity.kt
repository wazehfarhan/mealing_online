package com.mealma.mealapp.ui.settings

import android.os.Bundle
import android.widget.Button
import android.widget.EditText
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import com.mealma.mealapp.R
import com.mealma.mealapp.api.ApiClient
import com.mealma.mealapp.repository.HouseRepository
import kotlinx.coroutines.launch

class SettingsActivity : AppCompatActivity() {

    private lateinit var editTextBaseUrl: EditText
    private lateinit var buttonSaveUrl: Button
    private lateinit var buttonResetUrl: Button
    private lateinit var textViewUsername: TextView
    private lateinit var textViewRole: TextView
    private lateinit var textViewHouseName: TextView
    private lateinit var textViewHouseCode: TextView
    private lateinit var textViewMemberId: TextView
    private lateinit var editTextHouseName: EditText
    private lateinit var editTextHouseCode: EditText
    private lateinit var buttonCreateHouse: Button

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_settings)

        supportActionBar?.setDisplayHomeAsUpEnabled(true)
        supportActionBar?.title = "Settings"

        editTextBaseUrl = findViewById(R.id.editTextBaseUrl)
        buttonSaveUrl = findViewById(R.id.buttonSaveUrl)
        buttonResetUrl = findViewById(R.id.buttonResetUrl)
        textViewUsername = findViewById(R.id.textViewUsername)
        textViewRole = findViewById(R.id.textViewRole)
        textViewHouseName = findViewById(R.id.textViewHouseName)
        textViewHouseCode = findViewById(R.id.textViewHouseCode)
        textViewMemberId = findViewById(R.id.textViewMemberId)
        editTextHouseName = findViewById(R.id.editTextHouseName)
        editTextHouseCode = findViewById(R.id.editTextHouseCode)
        buttonCreateHouse = findViewById(R.id.buttonCreateHouse)

        val currentUrl = ApiClient.getBaseUrl(this)
        editTextBaseUrl.setText(currentUrl)

        buttonSaveUrl.setOnClickListener {
            val newUrl = editTextBaseUrl.text.toString().trim()
            if (newUrl.startsWith("http://") || newUrl.startsWith("https://")) {
                ApiClient.setBaseUrl(this, newUrl)
                Toast.makeText(this, "Base URL updated successfully", Toast.LENGTH_SHORT).show()
            } else {
                Toast.makeText(this, "URL must start with http:// or https://", Toast.LENGTH_SHORT).show()
            }
        }

        buttonResetUrl.setOnClickListener {
            ApiClient.setBaseUrl(this, ApiClient.DEFAULT_BASE_URL)
            editTextBaseUrl.setText(ApiClient.DEFAULT_BASE_URL)
            Toast.makeText(this, "Base URL reset to default", Toast.LENGTH_SHORT).show()
        }

        buttonCreateHouse.setOnClickListener {
            createHouse()
        }

        loadProfile()
    }

    private fun loadProfile() {
        val prefs = getSharedPreferences(ApiClient.PREFS_NAME, MODE_PRIVATE)
        val username = prefs.getString("username", "-") ?: "-"
        val role = prefs.getString("role", "-") ?: "-"
        val houseName = prefs.getString("house_name", "-") ?: "-"
        val houseCode = prefs.getString("house_code", "-") ?: "-"
        val memberId = prefs.getInt("member_id", 0)

        textViewUsername.text = "Username: $username"
        textViewRole.text = "Role: $role"
        textViewHouseName.text = "House: $houseName"
        textViewHouseCode.text = "House Code: $houseCode"
        textViewMemberId.text = "Member ID: ${if (memberId > 0) memberId else "-"}"
    }

    private fun createHouse() {
        val houseName = editTextHouseName.text.toString().trim()
        val houseCode = editTextHouseCode.text.toString().trim()

        if (houseName.isEmpty()) {
            editTextHouseName.error = "House name is required"
            return
        }

        val repository = HouseRepository(ApiClient.getInstance(this))
        buttonCreateHouse.isEnabled = false

        lifecycleScope.launch {
            try {
                val response = repository.createHouse(houseName, houseCode, "House created from Meal App")
                if (response.success && response.data != null) {
                    val house = response.data
                    val prefs = getSharedPreferences(ApiClient.PREFS_NAME, MODE_PRIVATE)
                    with(prefs.edit()) {
                        putInt("house_id", house.houseId)
                        putString("house_name", house.houseName)
                        putString("house_code", house.houseCode)
                        apply()
                    }
                    Toast.makeText(this@SettingsActivity, "House created successfully", Toast.LENGTH_SHORT).show()
                    loadProfile()
                    editTextHouseName.setText("")
                    editTextHouseCode.setText("")
                } else {
                    Toast.makeText(this@SettingsActivity, response.message, Toast.LENGTH_LONG).show()
                }
            } catch (e: Exception) {
                Toast.makeText(this@SettingsActivity, e.message ?: "Failed to create house", Toast.LENGTH_LONG).show()
            } finally {
                buttonCreateHouse.isEnabled = true
            }
        }
    }

    override fun onSupportNavigateUp(): Boolean {
        finish()
        return true
    }
}
