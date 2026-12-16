package com.mealma.mealapp.ui.register

import android.os.Bundle
import android.util.Patterns
import android.widget.ArrayAdapter
import android.widget.Button
import android.widget.EditText
import android.widget.Spinner
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.ViewModelProvider
import com.mealma.mealapp.R
import com.mealma.mealapp.viewmodel.AuthViewModel

class RegisterActivity : AppCompatActivity() {

    private val securityQuestions = listOf(
        "Select a security question",
        "What was your childhood nickname?",
        "In what city did you meet your spouse/significant other?",
        "What is the name of your favorite childhood friend?",
        "What street did you live on in third grade?",
        "What is your oldest sibling's middle name?",
        "What is the name of your first pet?",
        "What was your favorite food as a child?",
        "What school did you attend for sixth grade?",
        "What is your maternal grandmother's maiden name?",
        "In what city or town was your first job?",
        "What is the name of your favorite teacher?",
        "What is your favorite movie?",
        "What was the make of your first car?",
        "What is your favorite book?",
        "What is the name of the company of your first job?"
    )

    private lateinit var viewModel: AuthViewModel
    private lateinit var usernameInput: EditText
    private lateinit var emailInput: EditText
    private lateinit var passwordInput: EditText
    private lateinit var confirmPasswordInput: EditText
    private lateinit var securityQuestionInput: Spinner
    private lateinit var securityAnswerInput: EditText
    private lateinit var registerButton: Button

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_register)

        viewModel = ViewModelProvider(this)[AuthViewModel::class.java]
        usernameInput = findViewById(R.id.editTextRegisterUsername)
        emailInput = findViewById(R.id.editTextRegisterEmail)
        passwordInput = findViewById(R.id.editTextRegisterPassword)
        confirmPasswordInput = findViewById(R.id.editTextConfirmPassword)
        securityQuestionInput = findViewById(R.id.spinnerSecurityQuestion)
        securityAnswerInput = findViewById(R.id.editTextSecurityAnswer)
        registerButton = findViewById(R.id.buttonRegister)
        securityQuestionInput.adapter = ArrayAdapter(
            this,
            android.R.layout.simple_spinner_item,
            securityQuestions
        ).apply {
            setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        }

        registerButton.setOnClickListener { submitRegistration() }
        findViewById<TextView>(R.id.textViewBackToLogin).setOnClickListener { finish() }

        viewModel.isLoading.observe(this) { isLoading ->
            registerButton.isEnabled = !isLoading
            registerButton.text = if (isLoading) getString(R.string.loading) else getString(R.string.register)
        }
        viewModel.error.observe(this) { message ->
            if (!message.isNullOrBlank()) {
                Toast.makeText(this, message, Toast.LENGTH_LONG).show()
            }
        }
        viewModel.registerResult.observe(this) { result ->
            if (result?.success == true) {
                Toast.makeText(this, R.string.account_created_login, Toast.LENGTH_LONG).show()
                finish()
            }
        }
    }

    private fun submitRegistration() {
        val username = usernameInput.text.toString().trim()
        val email = emailInput.text.toString().trim()
        val password = passwordInput.text.toString()
        val confirmPassword = confirmPasswordInput.text.toString()
        val questionIndex = securityQuestionInput.selectedItemPosition
        val answer = securityAnswerInput.text.toString().trim()

        if (username.isBlank()) {
            usernameInput.error = getString(R.string.username) + " is required"
            return
        }
        if (!Patterns.EMAIL_ADDRESS.matcher(email).matches()) {
            emailInput.error = getString(R.string.invalid_email)
            return
        }
        if (password.length < 6) {
            passwordInput.error = getString(R.string.password) + " must be at least 6 characters"
            return
        }
        if (password != confirmPassword) {
            confirmPasswordInput.error = getString(R.string.passwords_do_not_match)
            return
        }
        if (questionIndex == 0) {
            Toast.makeText(this, R.string.select_security_question, Toast.LENGTH_SHORT).show()
            return
        }
        if (answer.length < 3) {
            securityAnswerInput.error = getString(R.string.security_answer_too_short)
            return
        }

        viewModel.register(
            username = username,
            email = email,
            password = password,
            securityQuestion = securityQuestionInput.selectedItem.toString(),
            securityAnswer = answer
        )
    }
}
