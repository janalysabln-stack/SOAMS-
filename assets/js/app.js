/**
 * SOAMS Client Application JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Quick tracker form on homepage
    const trackerForm = document.getElementById('soams-quick-tracker-form');
    if (trackerForm) {
        trackerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const sidInput = document.getElementById('quick-student-id');
            const resultBox = document.getElementById('quick-tracker-results');
            if (!sidInput || !resultBox) return;

            const sid = sidInput.value.trim();
            if (!sid) return;

            resultBox.innerHTML = '<p style="color:#64748b;">Searching records for Student ID: ' + sid + '...</p>';
            resultBox.style.display = 'block';

            fetch('api.php?action=track_by_student_id&student_id=' + encodeURIComponent(sid))
                .then(r => r.json())
                .then(data => {
                    if (!data.success || !data.results || data.results.length === 0) {
                        resultBox.innerHTML = '<div class="alert alert-danger" style="padding:10px;background:#fee2e2;color:#991b1b;border-radius:6px;">No appointment requests found for Student ID <b>' + sid + '</b>.</div>';
                        return;
                    }

                    let html = '<h4 style="margin-bottom:10px;color:#0f5132;">Found ' + data.results.length + ' appointment(s):</h4>';
                    html += '<table style="width:100%;font-size:13px;border-collapse:collapse;">';
                    html += '<tr style="background:#f1f5f9;"><th style="padding:6px;border:1px solid #e2e8f0;">Documents</th><th style="padding:6px;border:1px solid #e2e8f0;">Date & Time</th><th style="padding:6px;border:1px solid #e2e8f0;">Status</th></tr>';

                    data.results.forEach(item => {
                        html += '<tr>';
                        html += '<td style="padding:6px;border:1px solid #e2e8f0;"><b>' + item.documents + '</b></td>';
                        html += '<td style="padding:6px;border:1px solid #e2e8f0;">' + item.appt_date + ' @ ' + item.appt_time + '</td>';
                        html += '<td style="padding:6px;border:1px solid #e2e8f0;"><span class="status-badge badge-' + (item.status.toLowerCase().replace(/\s+/g, '-')) + '">' + item.status + '</span></td>';
                        html += '</tr>';
                    });
                    html += '</table>';
                    resultBox.innerHTML = html;
                })
                .catch(err => {
                    resultBox.innerHTML = '<div style="color:red;">Error connecting to API.</div>';
                });
        });
    }

    // Dynamic slot availability on appointment.php
    const dateInput = document.querySelector('input[type="date"][name="date"]');
    if (dateInput) {
        dateInput.addEventListener('change', function() {
            const val = this.value;
            if (!val) return;
            fetch('api.php?action=check_availability&date=' + encodeURIComponent(val))
                .then(r => r.json())
                .then(res => {
                    if (res.success && res.slots) {
                        console.log('Available slots for ' + val + ':', res.slots);
                    }
                });
        });
    }
});
