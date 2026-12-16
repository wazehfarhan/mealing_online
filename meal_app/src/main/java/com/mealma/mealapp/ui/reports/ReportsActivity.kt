package com.mealma.mealapp.ui.reports

import android.os.Bundle
import android.text.TextUtils
import android.view.LayoutInflater
import android.view.View
import android.widget.Button
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.ViewModelProvider
import com.mealma.mealapp.R
import com.mealma.mealapp.model.MonthlyReport
import com.mealma.mealapp.viewmodel.ReportViewModel
import java.util.Calendar

class ReportsActivity : AppCompatActivity() {

    private lateinit var viewModel: ReportViewModel
    private lateinit var linearLayoutReport: LinearLayout
    private lateinit var buttonGenerateReport: Button
    private lateinit var editTextMonth: EditText
    private lateinit var editTextYear: EditText
    private lateinit var textViewNoReport: TextView

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_reports)

        supportActionBar?.setDisplayHomeAsUpEnabled(true)
        supportActionBar?.title = "Monthly Report"

        viewModel = ViewModelProvider(this)[ReportViewModel::class.java]

        linearLayoutReport = findViewById(R.id.linearLayoutReport)
        buttonGenerateReport = findViewById(R.id.buttonGenerateReport)
        editTextMonth = findViewById(R.id.editTextMonth)
        editTextYear = findViewById(R.id.editTextYear)
        textViewNoReport = findViewById(R.id.textViewNoReport)

        buttonGenerateReport.setOnClickListener {
            generateReport()
        }

        viewModel.monthlyReport.observe(this) { report ->
            if (report.isNullOrEmpty()) {
                textViewNoReport.visibility = View.VISIBLE
                linearLayoutReport.visibility = View.GONE
            } else {
                textViewNoReport.visibility = View.GONE
                linearLayoutReport.visibility = View.VISIBLE
                linearLayoutReport.removeAllViews()
                for (memberReport in report) {
                    val view = createReportView(memberReport)
                    linearLayoutReport.addView(view)
                }
            }
        }

        viewModel.error.observe(this) { error ->
            if (!error.isNullOrEmpty()) {
                Toast.makeText(this, error, Toast.LENGTH_LONG).show()
            }
        }

        val date = Calendar.getInstance()
        val currentMonth = date.get(Calendar.MONTH) + 1
        val currentYear = date.get(Calendar.YEAR)
        editTextMonth.setText(currentMonth.toString())
        editTextYear.setText(currentYear.toString())

        viewModel.loadMonthlyReport(currentMonth, currentYear)
    }

    override fun onSupportNavigateUp(): Boolean {
        finish()
        return true
    }

    private fun generateReport() {
        val monthText = editTextMonth.text.toString().trim()
        val yearText = editTextYear.text.toString().trim()

        if (TextUtils.isEmpty(monthText) || TextUtils.isEmpty(yearText)) {
            Toast.makeText(this, "Please fill month and year", Toast.LENGTH_SHORT).show()
            return
        }

        val month = monthText.toIntOrNull() ?: 1
        val year = yearText.toIntOrNull() ?: 2026

        viewModel.loadMonthlyReport(month, year)
    }

    private fun createReportView(report: MonthlyReport): View {
        val view = LayoutInflater.from(this).inflate(R.layout.item_member_report, linearLayoutReport, false)

        view.findViewById<TextView>(R.id.textViewMemberName).text = report.name ?: "Member #${report.memberId}"
        view.findViewById<TextView>(R.id.textViewMemberMeals).text = "${report.totalMeals} meals"
        view.findViewById<TextView>(R.id.textViewMemberDeposits).text = "₹${report.totalDeposits}"
        view.findViewById<TextView>(R.id.textViewMemberCost).text = "₹${report.memberCost}"

        val balanceView = view.findViewById<TextView>(R.id.textViewMemberBalance)
        balanceView.text = "₹${report.balance}"
        if (report.balance >= 0) {
            balanceView.setTextColor(android.graphics.Color.parseColor("#10b981"))
        } else {
            balanceView.setTextColor(android.graphics.Color.parseColor("#ef4444"))
        }

        return view
    }
}
