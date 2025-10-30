$.post(self.ajaxurl, {
    action: 'bzw_get_lesson_progress',
    group_id: subGroupId,
    course_id: courseId,
    nonce: self.nonce
}, function(progressResp) {
    if (progressResp.success && Array.isArray(progressResp.data.progress)) {
        // New: render lesson progress grid
        const headers = progressResp.data.headers;
        const progress = progressResp.data.progress;
        let html = '<table class="bizworld-progress-table"><thead><tr><th>Student</th>';
        headers.forEach(function(h) {
            html += `<th title="${h.lesson_name}">${h.label}</th>`;
        });
        html += '<th>%</th></tr></thead><tbody>';
        progress.forEach(function(row) {
            html += `<tr><td>${row.user_name}</td>`;
            row.lessons.forEach(function(lesson) {
                html += `<td style="text-align:center"><span class="bizworld-progress-circle" title="${lesson.lesson_name}" style="display:inline-block;width:18px;height:18px;border-radius:50%;background:${lesson.completed ? '#4caf50' : '#e0e0e0'};"></span></td>`;
            });
            html += `<td>${row.percent}%</td></tr>`;
        });
        html += '</tbody></table>';
        $('.bizworld-progress-content').html(html);
    } else {
        $('.bizworld-progress-content').html('<em>No progress data found.</em>');
    }
});