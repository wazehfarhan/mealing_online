package com.mealma.mealapp.ui.expenses

import android.app.DatePickerDialog
import android.os.Bundle
import android.text.TextUtils
import android.view.LayoutInflater
import android.view.View
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.ViewModelProvider
import com.mealma.mealapp.R
import com.mealma.mealapp.model.Expense
import com.mealma.mealapp.viewmodel.ExpenseViewModel
import java.text.SimpleDateFormat
import java.util.Calendar
import java.util.Locale

class ExpensesActivity : AppCompatActivity() {

    private lateinit var viewModel: ExpenseViewModel
    private lateinit var linearLayoutExpenses: LinearLayout
    private lateinit var buttonAddExpense: android.widget.Button
    private lateinit var editTextAmount: EditText
    private lateinit var editTextCategory: EditText
    private lateinit var editTextDescription: EditText
    private lateinit var editTextExpenseDate: EditText
    private lateinit var textViewNoExpenses: TextView

    private val calendar = Calendar.getInstance()
    private val dateFormat = SimpleDateFormat("yyyy-MM-dd", Locale.getDefault())

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_expenses)

        supportActionBar?.setDisplayHomeAsUpEnabled(true)
        supportActionBar?.title = getString(R.string.expenses)

        viewModel = ViewModelProvider(this)[ExpenseViewModel::class.java]

        linearLayoutExpenses = findViewById(R.id.linearLayoutExpenses)
        buttonAddExpense = findViewById(R.id.buttonAddExpense)
        editTextAmount = findViewById(R.id.editTextExpenseAmount)
        editTextCategory = findViewById(R.id.editTextExpenseCategory)
        editTextDescription = findViewById(R.id.editTextExpenseDescription)
        editTextExpenseDate = findViewById(R.id.editTextExpenseDate)
        textViewNoExpenses = findViewById(R.id.textViewNoExpenses)

        editTextExpenseDate.setText(dateFormat.format(calendar.time))
        editTextExpenseDate.setOnClickListener {
            showDatePickerDialog()
        }

        buttonAddExpense.setOnClickListener {
            addExpense()
        }

        viewModel.expenses.observe(this) { expenses ->
            if (expenses.isNullOrEmpty()) {
                textViewNoExpenses.visibility = View.VISIBLE
                linearLayoutExpenses.visibility = View.GONE
            } else {
                textViewNoExpenses.visibility = View.GONE
                linearLayoutExpenses.visibility = View.VISIBLE
                linearLayoutExpenses.removeAllViews()
                for (expense in expenses) {
                    val view = createExpenseView(expense)
                    linearLayoutExpenses.addView(view)
                }
            }
        }

        viewModel.expenseResult.observe(this) { result ->
            if (result?.success == true) {
                Toast.makeText(this, result.message.ifEmpty { "Success" }, Toast.LENGTH_SHORT).show()
                editTextAmount.setText("")
                editTextCategory.setText("")
                editTextDescription.setText("")
                loadExpenses()
            }
        }

        viewModel.error.observe(this) { error ->
            if (!error.isNullOrEmpty()) {
                Toast.makeText(this, error, Toast.LENGTH_LONG).show()
            }
        }

        loadExpenses()
    }

    override fun onSupportNavigateUp(): Boolean {
        finish()
        return true
    }

    private fun showDatePickerDialog() {
        val dateListener = DatePickerDialog.OnDateSetListener { _, year, month, dayOfMonth ->
            calendar.set(Calendar.YEAR, year)
            calendar.set(Calendar.MONTH, month)
            calendar.set(Calendar.DAY_OF_MONTH, dayOfMonth)
            editTextExpenseDate.setText(dateFormat.format(calendar.time))
        }

        DatePickerDialog(
            this,
            dateListener,
            calendar.get(Calendar.YEAR),
            calendar.get(Calendar.MONTH),
            calendar.get(Calendar.DAY_OF_MONTH)
        ).show()
    }

    private fun loadExpenses() {
        val date = Calendar.getInstance()
        val startDate = SimpleDateFormat("yyyy-MM-01", Locale.getDefault()).format(date.time)
        val endDate = SimpleDateFormat("yyyy-MM-dd", Locale.getDefault()).format(date.time)
        viewModel.loadExpenses(startDate, endDate)
    }

    private fun addExpense() {
        val amountText = editTextAmount.text.toString().trim()
        val category = editTextCategory.text.toString().trim()
        val description = editTextDescription.text.toString().trim()
        val expenseDate = editTextExpenseDate.text.toString().trim()

        if (TextUtils.isEmpty(amountText) || TextUtils.isEmpty(category) || TextUtils.isEmpty(expenseDate)) {
            Toast.makeText(this, "Please fill all required fields", Toast.LENGTH_SHORT).show()
            return
        }

        val amount = amountText.toDoubleOrNull() ?: 0.0
        if (amount <= 0) {
            editTextAmount.error = "Enter valid amount"
            return
        }

        viewModel.addExpense(amount, category, description, expenseDate)
    }

    private fun createExpenseView(expense: Expense): View {
        val view = LayoutInflater.from(this).inflate(R.layout.item_expense, linearLayoutExpenses, false)

        view.findViewById<TextView>(R.id.textViewExpenseCategory).text = expense.category
        view.findViewById<TextView>(R.id.textViewExpenseAmount).text = "₹${expense.amount}"
        view.findViewById<TextView>(R.id.textViewExpenseDate).text = expense.expenseDate
        view.findViewById<TextView>(R.id.textViewExpenseDescription).text = expense.description ?: "-"

        view.setOnClickListener {
            showExpenseOptionsDialog(expense)
        }

        return view
    }

    private fun showExpenseOptionsDialog(expense: Expense) {
        val options = arrayOf("Edit Expense", "Delete Expense")
        AlertDialog.Builder(this)
            .setTitle("${expense.category} - ₹${expense.amount}")
            .setItems(options) { _, which ->
                when (which) {
                    0 -> showEditExpenseDialog(expense)
                    1 -> showDeleteExpenseDialog(expense)
                }
            }
            .setNegativeButton("Cancel", null)
            .show()
    }

    private fun showEditExpenseDialog(expense: Expense) {
        val amountInput = EditText(this).apply {
            setText(expense.amount.toString())
            inputType = android.text.InputType.TYPE_CLASS_NUMBER or android.text.InputType.TYPE_NUMBER_FLAG_DECIMAL
            hint = "Amount"
        }
        val categoryInput = EditText(this).apply {
            setText(expense.category)
            hint = "Category"
        }
        val descInput = EditText(this).apply {
            setText(expense.description ?: "")
            hint = "Description"
        }

        val container = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(50, 20, 50, 20)
            addView(amountInput)
            addView(categoryInput)
            addView(descInput)
        }

        AlertDialog.Builder(this)
            .setTitle("Edit Expense")
            .setView(container)
            .setPositiveButton("Save") { _, _ ->
                val amount = amountInput.text.toString().toDoubleOrNull()
                val cat = categoryInput.text.toString().trim()
                val desc = descInput.text.toString().trim()
                if (amount != null && amount > 0 && cat.isNotEmpty()) {
                    viewModel.updateExpense(expense.expenseId, amount, cat, desc, expense.expenseDate)
                }
            }
            .setNegativeButton("Cancel", null)
            .show()
    }

    private fun showDeleteExpenseDialog(expense: Expense) {
        AlertDialog.Builder(this)
            .setTitle("Delete Expense")
            .setMessage("Are you sure you want to delete this expense record?")
            .setPositiveButton("Delete") { _, _ ->
                viewModel.deleteExpense(expense.expenseId)
            }
            .setNegativeButton("Cancel", null)
            .show()
    }
}
