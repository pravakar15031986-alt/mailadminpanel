var usersList = [];
var groupsList = [];
document.addEventListener('DOMContentLoaded', function () {
   
    // Handle sidebar navigation
    const sidebarLinks = document.querySelectorAll('.sidebar-nav li.sidebar-item ');

    function activateSection(targetId) {
        // Remove all active classes
        sidebarLinks.forEach(link => link.classList.remove('active'));

        // Find and activate the matching nav link
        const activeLink = Array.from(sidebarLinks).find(link =>
            link.dataset.target === `#${targetId}`
        );
        if (activeLink) {
            activeLink.classList.add('active');
        }
        else if (targetId.startsWith('manage_group:')) {
            document.querySelectorAll('.sidebar-nav li.sidebar-item').forEach(link => {
                if (link.dataset.target === '#groups') {
                    link.classList.add('active');
                }
            });
        }
        else if (targetId === 'import_users') {
            document.querySelectorAll('.sidebar-nav li.sidebar-item').forEach(link => {
                if (link.dataset.target === '#users') {
                    link.classList.add('active');
                }
            });
        }

        renderTarget(`#${targetId}`);
    }

    // On nav link click
    sidebarLinks.forEach(link => {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            const target = this.dataset.target; // e.g. "#emails"
            const targetId = target.substring(1); // "emails"
            history.pushState(null, '', target);

            setTimeout(() => {
                location.reload();
            }, 0);
            // activateSection(targetId);

            // // Update URL hash
        });
    });

    // On page load or refresh
    window.addEventListener('DOMContentLoaded', () => {
        const hash = window.location.hash || '#dashboard';
        const targetId = hash.substring(1); // remove "#"
        activateSection(targetId);
    });

    // Optional: Handle back/forward browser navigation
    window.addEventListener('popstate', () => {
        const hash = window.location.hash || '#dashboard';
        const targetId = hash.substring(1);
        activateSection(targetId);
    });
});

// Add smooth scrolling for better UX
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();

        const href = this.getAttribute('href');

        if (href === '#') {
            // Scroll to top
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        } else {
            const target = document.querySelector(href);
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth'
                });
            }
        }
    });
});

function handleHash() {
  const h = location.hash.slice(1);            // e.g. "manage_group:deb.bie"
  if (!h) return;                              // no hash → do nothing (or load default)
  const [targetKey, uid] = h.split(':');
  const target = `#${targetKey}`;

  // Only act if it’s one of our known targets
  const validTargets = ['#dashboard','#settings','#groups','#users','#manage_group'];
  if (validTargets.includes(target)) {
    renderTarget(target, uid || null);
  }
}

// On page load
window.addEventListener('load', handleHash);

// If user clicks Back/Forward
window.addEventListener('hashchange', handleHash);


function logoutSubmit() {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = ''; // current page (adjust if needed)

    const methodInput = document.createElement('input');
    methodInput.type = 'hidden';
    methodInput.name = 'method';
    methodInput.value = 'logout';
    const csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = 'csrf_token';
    csrfInput.value = csrfToken;

    form.appendChild(methodInput);
    form.appendChild(csrfInput);
    document.body.appendChild(form);
    form.submit();
}

function ajaxRequest(method, url, data = null, callback) {
    const xhr = new XMLHttpRequest();
    xhr.open(method.toUpperCase(), url, true);

    // Set headers if POST
    if (method.toUpperCase() === 'POST') {
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    }

    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            if (xhr.status >= 200 && xhr.status < 300) {
                callback(null, xhr);
            } else {
                callback(xhr, null);
            }
        }
    };

    xhr.send(data);
}


function renderTarget(target,uid=null) {
    let anotherCallback = null;
    let titleForBreadCrumb = "";
    let breadcrumb = document.getElementById("breadcrumbContainer");
    
    console.log("Pravash => ", breadcrumb, titleForBreadCrumb);
    let input = {
        method: "GET",
        url: "",
        data: null,
        callback: (err, res, anotherCallback = null) => {
            if (err) {
                if (err.status == 404) {
                    document.getElementById("mainContainerAjaxContent").innerHTML = err.responseText;
                } else {
                    console.log('Request failed:', err);
                }
            } else {
                document.getElementById("mainContainerAjaxContent").innerHTML = res.responseText;
                if (typeof anotherCallback === "function") {
                    anotherCallback();
                }
            }
        }
    };

    console.log("Pravash => ", target, input);
    switch (target) {
        case "#dashboard":
            input.method = "GET";
            // input.url = "./pages/dashboard.php";
            input.url = "./pages/404.php";
            titleForBreadCrumb = "Dashboard";
            // console.log("Pravash => ", breadcrumb, titleForBreadCrumb);
            break;
        case "#settings":
            input.method = "GET";
            input.url = "./pages/settings.php";
            titleForBreadCrumb = "Settings";
            anotherCallback = function () {
                setTimeout(() => {
                    loadScriptOnce("./assets/custom/js/settings.js", () => { 
                        isInitalizedDatatable = false;
                    });
                }, 0);
            };
            break;
        case "#groups":
            input.method = "GET";
            input.url = "./pages/groups.php";
            titleForBreadCrumb = "Groups";
            // console.log("Pravash => ", breadcrumb, titleForBreadCrumb);
            anotherCallback = function () {
                setTimeout(() => {
                    loadScriptOnce("./assets/custom/js/groups.js", () => {
                        if (typeof setupUsersPage === "function") {
                            setupUsersPage();
                        }
                    });
                }, 0);
            };
            break;
        case "#users":
            input.method = "GET";
            input.url = "./pages/users.php";
            titleForBreadCrumb = "Users";
            // console.log("Pravash => ", breadcrumb, titleForBreadCrumb);
            anotherCallback = function () {
                setTimeout(() => {
                    loadScriptOnce("./assets/custom/js/users.js", () => {
                        if (typeof setupUsersPage === "function") {
                            setupUsersPage();
                        }
                    });
                    loadScriptOnce("./assets/js/cropper.min.js");
                }, 0);
            };
            break;
        
        case "#manage_group":
            if (!uid) {
                console.warn("renderTarget: #manage_group requires a uid argument.");
                return;
            }
            // Pass uid as query parameter (or POST data if you prefer)
            input.url = `./pages/manage_grp_meb.php?form_name=edit&uid=${encodeURIComponent(uid)}`;
            titleForBreadCrumb = "Group Members";
            anotherCallback = () => {
                setTimeout(() => {
                loadScriptOnce("./assets/custom/js/groups.js", () => {
                    if (typeof setupUsersPage === "function") setupUsersPage();
                });
                loadScriptOnce("./assets/js/cropper.min.js");
                }, 0);
            };
            break;

        case "#import_users":
            input.method = "GET";
            input.url = "./pages/import_users.php";
            titleForBreadCrumb = "Import Users";
            anotherCallback = function () {
                setTimeout(() => {
                    loadScriptOnce("./assets/custom/js/users.js", () => {
                        if (typeof setupUsersPage === "function") {
                            setupUsersPage();
                            uploadnewdesignuser();
                        }
                    });
                    loadScriptOnce("./assets/js/cropper.min.js");
                }, 0);
            };
            break;

        case "#managedepartment":
            input.method = "GET";
            input.url = "./pages/managedepartment.php";
            titleForBreadCrumb = "Manage Department";
            anotherCallback = function () {
                setTimeout(() => {
                    loadScriptOnce("./assets/custom/js/managedepartment.js", () => {
                        if (typeof setupUsersPage === "function") {
                            setupUsersPage();
                        }
                    });
                }, 0);
            };
            break;
        case "#requestlist":
            input.method = "GET";
            input.url = "./pages/requestlist.php";
            titleForBreadCrumb = "Request List";
            anotherCallback = function () {
                setTimeout(() => {
                    loadScriptOnce("./assets/custom/js/requestlist.js", () => {
                        if (typeof setupUsersPage === "function") {
                            setupUsersPage();
                        }
                    });
                }, 0);
            };
            break;

        case "#logs":
        input.method = "GET";
        input.url = "./pages/logs.php";
        titleForBreadCrumb = "Logs";
        anotherCallback = function () {
            setTimeout(() => {
                loadScriptOnce("./assets/custom/js/logs.js");
            }, 0);
        };
        break;

        default:
            input.method = "GET";
            input.url = "./pages/404.php";
            titleForBreadCrumb = "404";
            // console.log("Pravash => ", breadcrumb, titleForBreadCrumb);
    }

    // Attach callback after switch so it has access to `anotherCallback`
    input.callback = ((originalCallback => {
        return function (err, res) {
            originalCallback(err, res);
            if (!err && typeof anotherCallback === "function") {
                anotherCallback();
            }
        };
    })(input.callback));
    breadcrumb.innerHTML = titleForBreadCrumb;
    ajaxRequest(input.method, input.url, input.data, input.callback);

}
function loadScriptOnce(url, callback) {
    if (document.querySelector(`script[src="${url}"]`)) {
        if (typeof callback === 'function') callback();
        return;
    }

    const script = document.createElement('script');
    script.src = url;
    script.onload = () => {
        if (typeof callback === 'function') callback();
    };
    script.onerror = () => {
        console.error(`Failed to load script: ${url}`);
    };
    document.body.appendChild(script);
}

document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('refreshTarget', function (e) {
        closeSidebar();
        if (e.detail && e.detail.target) {
            renderTarget(e.detail.target);
        }
    });
});


function formsvloaderShow() {
    $(".savecustbtn").hide();
    $(".saveingspinnercustbtn").show();
}
