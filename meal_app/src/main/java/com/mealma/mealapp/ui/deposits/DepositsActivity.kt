package com.mealma.mealapp.ui.deposits

import android.app.DatePickerDialog
import android.os.Bundle
import android.text.TextUtils
import android.view.LayoutInflater
import android.view.View
import android.widget.ArrayAdapter
import android.widget.Button
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.Spinner
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.ViewModelProvider
import com.mealma.mealapp.R
import com.mealma.mealapp.model.Deposit
import com.mealma.mealapp.model.Member
import com.mealma.mealapp.viewmodel.DepositViewModel
import com.mealma.mealapp.viewmodel.MemberViewModel
import java.text.SimpleDateFormat
import java.util.Calendar
import java.util.Locale

class DepositsActivity : AppCompatActivity() {

    private lateinit var depositViewModel: DepositViewModel
    private lateinit var memberViewModel: MemberViewModel
    private lateinit var linearLayoutDeposits: LinearLayout
    private lateinit var buttonAddDeposit: Button
    private lateinit var spinnerMember: Spinner
    private lateinit var editTextAmount: EditText
    private lateinit var editTextDepositDate: EditText
    private lateinit var editTextDescription: EditText
    private lateinit var textViewNoDeposits: TextView

    private val memberList = mutableListOf<Member>()
    private val calendar = Calendar.getInstance()
    private val dateFormat = SimpleDateFormat("yyyy-MM-dd", Locale.getDefault())

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_deposits)

        supportActionBar?.setDisplayHomeAsUpEnabled(true)
        supportActionBar?.title = getString(R.string.deposits)

        depositViewModel = ViewModelProvider(this)[DepositViewModel::class.java]
        memberViewModel = ViewModelProvider(this)[MemberViewModel::class.java]

        linearLayoutDeposits = findViewById(R.id.linearLayoutDeposits)
        buttonAddDeposit = findViewById(R.id.buttonAddDeposit)
        spinnerMember = findViewById(R.id.spinnerMember)
        editTextAmount = findViewById(R.id.editTextAmount)
        editTextDepositDate = findViewById(R.id.editTextDepositDate)
        editTextDescription = findViewById(R.id.editTextDescription)
        textViewNoDeposits = findViewById(R.id.textViewNoDeposits)

        editTextDepositDate.setText(dateFormat.format(calendar.time))
        editTextDepositDate.setOnClickListener {
            showDatePickerDialog()
        }

        buttonAddDeposit.setOnClickListener {
            addDeposit()
        }

        memberViewModel.members.observe(this) { members ->
            memberList.clear()
            if (!members.isNullOrEmpty()) {
                memberList.addAll(members)
                val names = members.map { it.name }
                val adapter = ArrayAdapter(this, android.R.layout.simple_spinner_dropdown_item, names)
                spinnerMember.adapter = adapter
            } else {
                val adapter = ArrayAdapter(this, android.R.layout.simple_spinner_dropdown_item, listOf("No members available"))
                spinnerMember.adapter = adapter
            }
        }

        depositViewModel.deposits.observe(this) { deposits ->
            if (deposits.isNullOrEmpty()) {
                textViewNoDeposits.visibility = View.VISIBLE
                linearLayoutDeposits.visibility = View.GONE
            } else {
                textViewNoDeposits.visibility = View.GONE
                linearLayoutDeposits.visibility = View.VISIBLE
                linearLayoutDeposits.removeAllViews()
                for (deposit in deposits) {
                    val view = createDepositView(deposit)
                    linearLayoutDeposits.addView(view)
                }
            }
        }

        depositViewModel.depositResult.observe(this) { result ->
            if (result?.success == true) {
                Toast.makeText(this, result.message.ifEmpty { "Success" }, Toast.LENGTH_SHORT).show()
                editTextAmount.setText("")
                editTextDescription.setText("")
                loadDeposits()
            }
        }

        depositViewModel.error.observe(this) { error ->
            if (!error.isNullOrEmpty()) {
                Toast.makeText(this, error, Toast.LENGTH_LONG).show()
            }
        }

        memberViewModel.loadMembers()
        loadDeposits()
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
            editTextDepositDate.setText(dateFormat.format(calendar.time))
        }

        DatePickerDialog(
            this,
            dateListener,
            calendar.get(Calendar.YEAR),
            calendar.get(Calendar.MONTH),
            calendar.get(Calendar.DAY_OF_MONTH)
        ).show()
    }

    private fun loadDeposits() {
        val date = Calendar.getInstance()
        val startDate = SimpleDateFormat("yyyy-MM-01", Locale.getDefault()).format(date.time)
        val endDate = SimpleDateFormat("yyyy-MM-dd", Locale.getDefault()).format(date.time)
        depositViewModel.loadDeposits(startDate, endDate)
    }

    private fun addDeposit() {
        if (memberList.isEmpty()) {
            Toast.makeText(this, "Please add members first", Toast.LENGTH_SHORT).show()
            return
        }

        val selectedIndex = spinnerMember.selectedItemPosition
        if (selectedIndex < 0 || selectedIndex >= memberList.size) {
            Toast.makeText(this, "Please select a valid member", Toast.LENGTH_SHORT).show()
            return
        }

        val member = memberList[selectedIndex]
        val amountText = editTextAmount.text.toString().trim()
        val depositDate = editTextDepositDate.text.toString().trim()
        val description = editTextDescription.text.toString().trim()

        if (TextUtils.isEmpty(amountText) || TextUtils.isEmpty(depositDate)) {
            Toast.makeText(this, "Please fill required fields", Toast.LENGTH_SHORT).show()
            return
        }

        val amount = amountText.toDoubleOrNull() ?: 0.0
        if (amount <= 0) {
            editTextAmount.error = "Enter valid amount"
            return
        }

        depositViewModel.addDeposit(member.memberId, amount, depositDate, description)
    }

    private fun createDepositView(deposit: Deposit): View {
        val view = LayoutInflater.from(this).inflate(R.layout.item_deposit, linearLayoutDeposits, false)

        view.findViewById<TextView>(R.id.textViewDepositMember).text = deposit.memberName ?: "Member #${deposit.memberId}"
        view.findViewById<TextView>(R.id.textViewDepositAmount).text = "₹${deposit.amount}"
        view.findViewById<TextView>(R.id.textViewDepositDate).text = deposit.depositDate
        view.findViewById<TextView>(R.id.textViewDepositDescription).text = deposit.description ?: "-"

        view.setOnClickListener {
            showDepositOptionsDialog(deposit)
        }

        return view
    }

    private fun showDepositOptionsDialog(deposit: Deposit) {
        val options = arrayOf("Edit Deposit", "Delete Deposit")
        AlertDialog.Builder(this)
            .setTitle("${deposit.memberName ?: "Member"} - ₹${deposit.amount}")
            .setItems(options) { _, which ->
                when (which) {
                    0 -> showEditDepositDialog(deposit)
                    1 -> showDeleteDepositDialog(deposit)
                }
            }
            .setNegativeButton("Cancel", null)
            .show()
    }

    private fun showEditDepositDialog(deposit: Deposit) {
        val amountInput = EditText(this).apply {
            setText(deposit.amount.toString())
            inputType = android.text.InputType.TYPE_CLASS_NUMBER or android.text.InputType.TYPE_NUMBER_FLAG_DECIMAL
            hint = "Amount"
        }
        val descInput = EditText(this).apply {
            setText(deposit.description ?: "")
            hint = "Description"
        }

        val container = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(50, 20, 50, 20)
            addView(amountInput)
            addView(descInput)
        }

        AlertDialog.Builder(this)
            .setTitle("Edit Deposit")
            .setView(container)
            .setPositiveButton("Save") { _, _ ->
                val amount = amountInput.text.toString().toDoubleOrNull()
                val desc = descInput.text.toString().trim()
                if (amount != null && amount > 0) {
                    depositViewModel.updateDeposit(deposit.depositId, deposit.memberId, amount, deposit.depositDate, desc)
                }
            }
            .setNegativeButton("Cancel", null)
            .show()
    }

    private fun showDeleteDepositDialog(deposit: Deposit) {
        AlertDialog.Builder(this)
            .setTitle("Delete Deposit")
            .setMessage("Are you sure you want to delete this deposit record?")
            .setPositiveButton("Delete") { _, _ ->
                depositViewModel.deleteDeposit(deposit.depositId)
            }
            .setNegativeButton("Cancel", null)
            .show()
    }
}
