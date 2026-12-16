package com.mealma.mealapp.ui.login

import android.content.Intent
import android.os.Bundle
import android.text.TextUtils
import android.widget.Button
import android.widget.EditText
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.ViewModelProvider
import com.mealma.mealapp.R
import com.mealma.mealapp.api.ApiClient
import com.mealma.mealapp.ui.dashboard.DashboardActivity
import com.mealma.mealapp.ui.register.RegisterActivity
import com.mealma.mealapp.ui.settings.SettingsActivity
import com.mealma.mealapp.viewmodel.AuthViewModel

class LoginActivity : AppCompatActivity() {

    private lateinit var viewModel: AuthViewModel
    private lateinit var editTextUsername: EditText
    private lateinit var editTextPassword: EditText
    private lateinit var buttonLogin: Button

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_login)

        viewModel = ViewModelProvider(this).get(AuthViewModel::class.java)

        editTextUsername = findViewById(R.id.editTextUsername)
        editTextPassword = findViewById(R.id.editTextPassword)
        buttonLogin = findViewById(R.id.buttonLogin)

        buttonLogin.setOnClickListener {
            attemptLogin()
        }
        findViewById<TextView>(R.id.textViewRegister).setOnClickListener {
            startActivity(Intent(this, RegisterActivity::class.java))
        }
        findViewById<TextView>(R.id.textViewServerSettings).setOnClickListener {
            startActivity(Intent(this, SettingsActivity::class.java))
        }

        viewModel.loginResult.observe(this) { result ->
            if (result?.success == true) {
                val user = result.data
                if (user != null) {
                    saveUserToPrefs(user)
                    navigateToDashboard()
                }
            } else {
                Toast.makeText(this, result?.message ?: "Login failed", Toast.LENGTH_LONG).show()
            }
        }

        viewModel.currentUser.observe(this) { result ->
            if (result?.success == true && result.data != null) {
                saveUserToPrefs(result.data)
                navigateToDashboard()
            }
        }

        viewModel.error.observe(this) { error ->
            if (!error.isNullOrEmpty()) {
                Toast.makeText(this, error, Toast.LENGTH_LONG).show()
            }
        }

        viewModel.isLoading.observe(this) { isLoading ->
            buttonLogin.isEnabled = !isLoading
            if (isLoading) {
                buttonLogin.text = "Logging in..."
            } else {
                buttonLogin.text = getString(R.string.login)
            }
        }

        checkExistingSession()
    }

    private fun checkExistingSession() {
        val prefs = getSharedPreferences(ApiClient.PREFS_NAME, MODE_PRIVATE)
        val userId = prefs.getInt("user_id", 0)
        if (userId > 0) {
            viewModel.getCurrentUser()
        }
    }

    private fun saveUserToPrefs(user: com.mealma.mealapp.model.User) {
        val prefs = getSharedPreferences(ApiClient.PREFS_NAME, MODE_PRIVATE)
        with(prefs.edit()) {
            putInt("user_id", user.userId)
            putString("username", user.username)
            putString("role", user.role)
            putInt("house_id", user.houseId ?: 0)
            putString("house_name", user.houseName ?: "")
            putString("house_code", user.houseCode ?: "")
            putInt("member_id", user.memberId ?: 0)
            apply()
        }
    }

    private fun navigateToDashboard() {
        val intent = Intent(this, DashboardActivity::class.java)
        startActivity(intent)
        finish()
    }

    private fun attemptLogin() {
        val username = editTextUsername.text.toString().trim()
        val password = editTextPassword.text.toString().trim()

        if (TextUtils.isEmpty(username)) {
            editTextUsername.error = "Username is required"
            editTextUsername.requestFocus()
            return
        }

        if (TextUtils.isEmpty(password)) {
            editTextPassword.error = "Password is required"
            editTextPassword.requestFocus()
            return
        }

        viewModel.login(username, password)
    }
}
