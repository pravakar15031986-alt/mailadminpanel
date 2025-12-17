$(document).ready(function () {

    const container = $("#nginxLogContainer");
    let source = null;
    let disconnectedShown = false;

    function startStream() {
        if (source) return;

        disconnectedShown = false;
        source = new EventSource("manage/logs_sse.php");

        source.onmessage = function (e) {
            if (!e.data) return; // ignore heartbeats

            container.append(
                `<div class="log-line">${formatLine(e.data)}</div>`
            );
            container.scrollTop(container[0].scrollHeight);
        };

        source.onerror = function () {
            if (!disconnectedShown) {
                container.append(
                    "<div style='color:red;'>Log stream disconnected</div>"
                );
                disconnectedShown = true;
            }
            stopStream();
        };
    }

    function stopStream() {
        if (source) {
            source.close();
            source = null;
        }
    }

    function formatLine(line) {
        if (line.includes("[error]")) {
            return `<span style="color:#ff4d4d">${line}</span>`;
        }
        if (line.includes("[warn]") || line.includes("Warning")) {
            return `<span style="color:#ffaa00">${line}</span>`;
        }
        if (line.includes("[notice]")) {
            return `<span style="color:#4da6ff">${line}</span>`;
        }
        return `<span>${line}</span>`;
    }

    $("#pauseLogs").on("click", stopStream);
    $("#resumeLogs").on("click", startStream);
    $("#clearLogs").on("click", () => container.empty());

    //  Correct way to close SSE when leaving page
    window.addEventListener("pagehide", stopStream);

    startStream();
});
