package com.mealma.mealapp.ui.members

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
import com.mealma.mealapp.model.Member
import com.mealma.mealapp.viewmodel.MemberViewModel
import java.text.SimpleDateFormat
import java.util.Calendar
import java.util.Locale

class MembersActivity : AppCompatActivity() {

    private lateinit var viewModel: MemberViewModel
    private lateinit var linearLayoutMembers: LinearLayout
    private lateinit var buttonAddMember: Button
    private lateinit var editTextName: EditText
    private lateinit var editTextPhone: EditText
    private lateinit var editTextEmail: EditText
    private lateinit var editTextJoinDate: EditText
    private lateinit var textViewNoMembers: TextView

    private val calendar = Calendar.getInstance()
    private val dateFormat = SimpleDateFormat("yyyy-MM-dd", Locale.getDefault())

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_members)

        supportActionBar?.setDisplayHomeAsUpEnabled(true)
        supportActionBar?.title = getString(R.string.members)

        viewModel = ViewModelProvider(this)[MemberViewModel::class.java]

        linearLayoutMembers = findViewById(R.id.linearLayoutMembers)
        buttonAddMember = findViewById(R.id.buttonAddMember)
        editTextName = findViewById(R.id.editTextName)
        editTextPhone = findViewById(R.id.editTextPhone)
        editTextEmail = findViewById(R.id.editTextEmail)
        editTextJoinDate = findViewById(R.id.editTextJoinDate)
        textViewNoMembers = findViewById(R.id.textViewNoMembers)

        editTextJoinDate.setText(dateFormat.format(calendar.time))
        editTextJoinDate.setOnClickListener {
            showDatePickerDialog(editTextJoinDate)
        }

        buttonAddMember.setOnClickListener {
            addMember()
        }

        viewModel.members.observe(this) { members ->
            if (members.isNullOrEmpty()) {
                textViewNoMembers.visibility = View.VISIBLE
                linearLayoutMembers.visibility = View.GONE
            } else {
                textViewNoMembers.visibility = View.GONE
                linearLayoutMembers.visibility = View.VISIBLE
                linearLayoutMembers.removeAllViews()
                for (member in members) {
                    val view = createMemberView(member)
                    linearLayoutMembers.addView(view)
                }
            }
        }

        viewModel.error.observe(this) { error ->
            if (!error.isNullOrEmpty()) {
                Toast.makeText(this, error, Toast.LENGTH_LONG).show()
            }
        }

        viewModel.memberResult.observe(this) { result ->
            if (result?.success == true) {
                Toast.makeText(this, result.message.ifEmpty { "Success" }, Toast.LENGTH_SHORT).show()
                editTextName.setText("")
                editTextPhone.setText("")
                editTextEmail.setText("")
                editTextJoinDate.setText(dateFormat.format(calendar.time))
                viewModel.loadMembers()
            }
        }

        viewModel.loadMembers()
    }

    override fun onResume() {
        super.onResume()
        viewModel.loadMembers()
    }

    override fun onSupportNavigateUp(): Boolean {
        finish()
        return true
    }

    private fun showDatePickerDialog(targetEditText: EditText) {
        val dateListener = DatePickerDialog.OnDateSetListener { _, year, month, dayOfMonth ->
            calendar.set(Calendar.YEAR, year)
            calendar.set(Calendar.MONTH, month)
            calendar.set(Calendar.DAY_OF_MONTH, dayOfMonth)
            targetEditText.setText(dateFormat.format(calendar.time))
        }

        DatePickerDialog(
            this,
            dateListener,
            calendar.get(Calendar.YEAR),
            calendar.get(Calendar.MONTH),
            calendar.get(Calendar.DAY_OF_MONTH)
        ).show()
    }

    private fun addMember() {
        val name = editTextName.text.toString().trim()
        val phone = editTextPhone.text.toString().trim()
        val email = editTextEmail.text.toString().trim()
        val joinDate = editTextJoinDate.text.toString().trim()

        if (TextUtils.isEmpty(name)) {
            editTextName.error = "Name is required"
            editTextName.requestFocus()
            return
        }
        if (TextUtils.isEmpty(phone)) {
            editTextPhone.error = "Phone is required"
            editTextPhone.requestFocus()
            return
        }
        if (TextUtils.isEmpty(joinDate)) {
            editTextJoinDate.error = "Join date is required"
            editTextJoinDate.requestFocus()
            return
        }

        viewModel.createMember(name, phone, email, joinDate)
    }

    private fun createMemberView(member: Member): View {
        val view = LayoutInflater.from(this).inflate(R.layout.item_member, linearLayoutMembers, false)

        view.findViewById<TextView>(R.id.textViewMemberName).text = member.name
        view.findViewById<TextView>(R.id.textViewMemberPhone).text = member.phone ?: "-"
        view.findViewById<TextView>(R.id.textViewMemberEmail).text = member.email ?: "-"

        val statusView = view.findViewById<TextView>(R.id.textViewMemberStatus)
        statusView.text = member.status ?: "active"
        if (member.status == "active") {
            statusView.setTextColor(android.graphics.Color.parseColor("#10b981"))
        } else {
            statusView.setTextColor(android.graphics.Color.parseColor("#ef4444"))
        }

        view.setOnClickListener {
            showMemberOptionsDialog(member)
        }

        return view
    }

    private fun showMemberOptionsDialog(member: Member) {
        val options = arrayOf("Edit Member", "Delete Member")
        AlertDialog.Builder(this)
            .setTitle(member.name)
            .setItems(options) { dialog, which ->
                when (which) {
                    0 -> showEditMemberDialog(member)
                    1 -> showDeleteConfirmationDialog(member)
                }
            }
            .setNegativeButton("Cancel", null)
            .show()
    }

    private fun showEditMemberDialog(member: Member) {
        val nameInput = EditText(this).apply { setText(member.name); hint = "Name" }
        val phoneInput = EditText(this).apply { setText(member.phone); hint = "Phone" }
        val emailInput = EditText(this).apply { setText(member.email); hint = "Email" }
        val statusSpinner = Spinner(this).apply {
            adapter = ArrayAdapter(this@MembersActivity, android.R.layout.simple_spinner_dropdown_item, listOf("active", "inactive"))
            setSelection(if (member.status == "inactive") 1 else 0)
        }

        val container = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(50, 20, 50, 20)
            addView(nameInput)
            addView(phoneInput)
            addView(emailInput)
            addView(TextView(this@MembersActivity).apply { text = "Status:" })
            addView(statusSpinner)
        }

        AlertDialog.Builder(this)
            .setTitle("Edit Member")
            .setView(container)
            .setPositiveButton("Save") { _, _ ->
                val newName = nameInput.text.toString().trim()
                val newPhone = phoneInput.text.toString().trim()
                val newEmail = emailInput.text.toString().trim()
                val newStatus = statusSpinner.selectedItem.toString()
                if (newName.isNotEmpty()) {
                    viewModel.updateMember(member.memberId, newName, newPhone, newEmail, newStatus)
                }
            }
            .setNegativeButton("Cancel", null)
            .show()
    }

    private fun showDeleteConfirmationDialog(member: Member) {
        AlertDialog.Builder(this)
            .setTitle("Delete Member")
            .setMessage("Are you sure you want to delete ${member.name}?")
            .setPositiveButton("Delete") { _, _ ->
                viewModel.deleteMember(member.memberId)
            }
            .setNegativeButton("Cancel", null)
            .show()
    }
}
