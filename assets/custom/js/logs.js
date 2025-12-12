$(document).ready(function () {
    function loadLogs(scrollToBottom = false) {
        $.ajax({
            url: "manage/logs_ajax.php",
            method: "GET",
            dataType: "json",
            success: function (resp) {
                if (!resp.success) {
                    $("#nginxLogContainer").html(
                        "<span style='color:red;'>Failed to load logs.</span>"
                    );
                    return;
                }

                let formatted = formatLogs(resp.logs);

                $("#nginxLogContainer").html(formatted);

                if (scrollToBottom) {
                    let container = $("#nginxLogContainer");
                    container.scrollTop(container[0].scrollHeight);
                }
            },
            error: function () {
                $("#nginxLogContainer").html(
                    "<span style='color:red;'>Error loading logs.</span>"
                );
            }
        });
    }

    // Pretty-format logs with colors
    function formatLogs(lines) {
        return lines
            .map(line => {
                if (line.includes("[error]")) {
                    return `<span style='color:#ff4d4d;'>${line}</span>`;
                }
                if (line.includes("[warn]") || line.includes("Warning")) {
                    return `<span style='color:#ffaa00;'>${line}</span>`;
                }
                if (line.includes("[notice]")) {
                    return `<span style='color:#4da6ff;'>${line}</span>`;
                }
                return `<span>${line}</span>`;
            })
            .join("<br>");
    }

    // Load logs immediately
    loadLogs(true);

    // Auto-refresh every 10 seconds
    setInterval(() => {
        loadLogs(false);
    }, 10000);
});
