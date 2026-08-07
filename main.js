(function () {
    "use strict";

    var instances = document.querySelectorAll(".aerocore-hotboard");
    if (!instances.length) {
        return;
    }

    function afterPageLoad(callback) {
        var run = function () {
            if ("requestIdleCallback" in window) {
                window.requestIdleCallback(callback, { timeout: 1800 });
            } else {
                window.setTimeout(callback, 180);
            }
        };
        if (document.readyState === "complete") {
            run();
        } else {
            window.addEventListener("load", run, { once: true });
        }
    }

    function formatHotValue(value) {
        var number = Number(value);
        if (!Number.isFinite(number) || number <= 0) {
            return "";
        }
        if (number >= 100000000) {
            return (number / 100000000).toFixed(number >= 1000000000 ? 0 : 1).replace(/\.0$/, "") + "亿";
        }
        if (number >= 10000) {
            return (number / 10000).toFixed(number >= 100000 ? 0 : 1).replace(/\.0$/, "") + "万";
        }
        return new Intl.NumberFormat("zh-CN").format(number);
    }

    function formatUpdateTime(value) {
        if (!value) {
            return "";
        }
        var date = new Date(value);
        if (Number.isNaN(date.getTime())) {
            return "";
        }
        return new Intl.DateTimeFormat("zh-CN", {
            timeZone: "Asia/Shanghai",
            hour: "2-digit",
            minute: "2-digit",
            hour12: false
        }).format(date) + " 更新";
    }

    function formatEarthquakeTime(value) {
        if (!value) {
            return "";
        }
        var normalized = String(value).replace(" ", "T") + "+08:00";
        var date = new Date(normalized);
        if (Number.isNaN(date.getTime())) {
            return String(value);
        }
        return new Intl.DateTimeFormat("zh-CN", {
            timeZone: "Asia/Shanghai",
            month: "2-digit",
            day: "2-digit",
            hour: "2-digit",
            minute: "2-digit",
            hour12: false
        }).format(date).replace(/\//g, "-");
    }

    function applyLinkBehavior(link, options) {
        if (options.openNewWindow) {
            link.target = "_blank";
            link.rel = "noopener noreferrer nofollow";
        } else {
            link.rel = "nofollow";
        }
    }

    function createStandardItem(item, options) {
        var row = document.createElement("li");
        row.className = "aerocore-hotboard__item";
        var link = document.createElement("a");
        link.className = "aerocore-hotboard__link";
        link.href = item.url;
        applyLinkBehavior(link, options);

        var rank = document.createElement("span");
        rank.className = "aerocore-hotboard__rank";
        rank.textContent = String(item.index || "-");
        if (item.index > 0 && item.index <= 3) {
            rank.classList.add("is-top-" + item.index);
        }

        var title = document.createElement("span");
        title.className = "aerocore-hotboard__item-title";
        title.textContent = item.title || "";
        link.appendChild(rank);
        link.appendChild(title);

        if (options.showHotValue) {
            var hotText = formatHotValue(item.hot_value);
            if (hotText) {
                var hot = document.createElement("span");
                hot.className = "aerocore-hotboard__hot";
                hot.textContent = hotText;
                hot.setAttribute("aria-label", "热度 " + hotText);
                link.appendChild(hot);
            }
        }
        row.appendChild(link);
        return row;
    }

    function createEarthquakeItem(item, options) {
        var extra = item.extra || {};
        var magnitude = Number(extra.magnitude || item.hot_value || 0);
        var row = document.createElement("li");
        row.className = "aerocore-hotboard__item aerocore-hotboard__item--earthquake";
        var link = document.createElement("a");
        link.className = "aerocore-hotboard__earthquake";
        link.href = item.url;
        applyLinkBehavior(link, options);

        var badge = document.createElement("span");
        badge.className = "aerocore-hotboard__magnitude";
        if (magnitude >= 6) {
            badge.classList.add("is-severe");
        } else if (magnitude >= 4.5) {
            badge.classList.add("is-strong");
        } else {
            badge.classList.add("is-normal");
        }
        badge.textContent = magnitude > 0 ? magnitude.toFixed(1) + "级" : "--级";

        var content = document.createElement("span");
        content.className = "aerocore-hotboard__earthquake-content";
        var location = document.createElement("span");
        location.className = "aerocore-hotboard__earthquake-location";
        location.textContent = extra.location || String(item.title || "").replace(/^M[0-9.]+\s*/, "");
        content.appendChild(location);

        var details = [];
        if (options.showEarthquakeTime && extra.time) {
            details.push(formatEarthquakeTime(extra.time));
        }
        if (options.showEarthquakeDepth && Number(extra.depth) > 0) {
            details.push("深度 " + Number(extra.depth) + " 千米");
        }
        if (details.length) {
            var meta = document.createElement("span");
            meta.className = "aerocore-hotboard__earthquake-meta";
            meta.textContent = details.join(" · ");
            content.appendChild(meta);
        }

        if (extra.is_major || extra.is_significant) {
            var major = document.createElement("span");
            major.className = "aerocore-hotboard__major";
            major.textContent = "重大";
            content.appendChild(major);
        }

        link.appendChild(badge);
        link.appendChild(content);
        row.appendChild(link);
        return row;
    }

    function createHistoryItem(item) {
        var extra = item.extra || {};
        var year = extra.year || "--";
        var titleText = item.title || "";
        if (year !== "--") {
            titleText = titleText.replace(new RegExp("^" + year + "年?\\s*"), "");
        }

        var row = document.createElement("li");
        row.className = "aerocore-hotboard__item aerocore-hotboard__item--history";
        var content = document.createElement("div");
        content.className = "aerocore-hotboard__history";
        var badge = document.createElement("span");
        badge.className = "aerocore-hotboard__year";
        badge.textContent = year + (year === "--" ? "" : "年");
        var title = document.createElement("span");
        title.className = "aerocore-hotboard__history-title";
        title.textContent = titleText;
        content.appendChild(badge);
        content.appendChild(title);
        row.appendChild(content);
        return row;
    }

    function createItem(item, options, platform) {
        if (platform === "earthquake") {
            return createEarthquakeItem(item, options);
        }
        if (platform === "history") {
            return createHistoryItem(item);
        }
        return createStandardItem(item, options);
    }

    function init(root) {
        if (root.dataset.initialized === "1") {
            return;
        }
        root.dataset.initialized = "1";

        var tabs = Array.prototype.slice.call(root.querySelectorAll(".aerocore-hotboard__tab"));
        var list = root.querySelector(".aerocore-hotboard__list");
        var skeleton = root.querySelector(".aerocore-hotboard__skeleton");
        var message = root.querySelector(".aerocore-hotboard__message");
        var messageText = root.querySelector(".aerocore-hotboard__message-text");
        var retry = root.querySelector(".aerocore-hotboard__retry");
        var refresh = root.querySelector(".aerocore-hotboard__refresh");
        var refreshText = root.querySelector(".aerocore-hotboard__refresh-text");
        var updated = root.querySelector(".aerocore-hotboard__updated");
        var memoryCache = Object.create(null);
        var controller = null;
        var currentPlatform = root.dataset.defaultPlatform || "weibo";
        var refreshCooldownUntil = 0;

        var options = {
            endpoint: root.dataset.endpoint,
            refreshEndpoint: root.dataset.refreshEndpoint,
            restNonce: root.dataset.restNonce || "",
            adminRefresh: root.dataset.adminRefresh === "1",
            count: Math.max(5, Math.min(20, Number(root.dataset.count) || 10)),
            cacheMinutes: Math.max(5, Math.min(60, Number(root.dataset.cacheMinutes) || 10)),
            showHotValue: root.dataset.showHotValue === "1",
            showUpdateTime: root.dataset.showUpdateTime === "1",
            showEarthquakeTime: root.dataset.showEarthquakeTime === "1",
            showEarthquakeDepth: root.dataset.showEarthquakeDepth === "1",
            openNewWindow: root.dataset.openNewWindow === "1",
            errorText: root.dataset.errorText || "榜单暂时加载失败，请稍后重试"
        };

        function setState(state) {
            skeleton.hidden = state !== "loading";
            list.hidden = state !== "ready";
            message.hidden = state !== "error";
            root.setAttribute("aria-busy", state === "loading" ? "true" : "false");
        }

        function setRefreshBusy(busy) {
            if (!refresh) {
                return;
            }
            refresh.disabled = busy;
            refresh.classList.toggle("is-loading", busy);
            if (refreshText) {
                refreshText.textContent = busy ? "刷新中" : (options.adminRefresh ? "强刷" : "刷新");
            }
        }

        function selectTab(platform, moveFocus) {
            currentPlatform = platform;
            tabs.forEach(function (tab) {
                var active = tab.dataset.platform === platform;
                tab.classList.toggle("is-active", active);
                tab.setAttribute("aria-selected", active ? "true" : "false");
                tab.tabIndex = active ? 0 : -1;
                if (active && moveFocus) {
                    tab.focus();
                }
            });
        }

        function render(data, statusText) {
            var fragment = document.createDocumentFragment();
            (data.items || []).forEach(function (item) {
                fragment.appendChild(createItem(item, options, currentPlatform));
            });
            list.replaceChildren(fragment);
            list.className = "aerocore-hotboard__list is-" + currentPlatform;

            if (statusText) {
                updated.textContent = statusText;
            } else if (options.showUpdateTime) {
                var time = formatUpdateTime(data.update_time);
                updated.textContent = data.cache_status === "stale" && time ? time + " · 缓存" : time;
            } else {
                updated.textContent = "";
            }
            setState("ready");
        }

        function showError(text) {
            updated.textContent = "";
            messageText.textContent = text || options.errorText;
            setState("error");
        }

        function buildUrl(base, platform, cacheBust) {
            var url = new URL(base, window.location.origin);
            url.searchParams.set("type", platform);
            url.searchParams.set("count", String(options.count));
            url.searchParams.set("cache_minutes", String(options.cacheMinutes));
            if (cacheBust) {
                url.searchParams.set("_refresh", String(Date.now()));
            }
            return url;
        }

        function load(platform, bypassMemory) {
            selectTab(platform, false);
            if (!bypassMemory && memoryCache[platform]) {
                render(memoryCache[platform], "");
                return Promise.resolve(memoryCache[platform]);
            }

            if (controller) {
                controller.abort();
            }
            controller = new AbortController();
            setState("loading");
            var url = buildUrl(options.endpoint, platform, bypassMemory);

            return fetch(url.toString(), {
                method: "GET",
                credentials: "same-origin",
                cache: bypassMemory ? "no-store" : "default",
                headers: { Accept: "application/json" },
                signal: controller.signal
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error("HTTP " + response.status);
                    }
                    return response.json();
                })
                .then(function (data) {
                    if (!data || !Array.isArray(data.items) || !data.items.length) {
                        throw new Error("Invalid payload");
                    }
                    memoryCache[platform] = data;
                    if (currentPlatform === platform) {
                        render(data, "");
                    }
                    return data;
                })
                .catch(function (error) {
                    if (error.name !== "AbortError" && currentPlatform === platform) {
                        showError();
                    }
                    throw error;
                });
        }

        function forceRefresh(platform) {
            var url = buildUrl(options.refreshEndpoint, platform, true);
            return fetch(url.toString(), {
                method: "POST",
                credentials: "same-origin",
                cache: "no-store",
                headers: {
                    Accept: "application/json",
                    "X-WP-Nonce": options.restNonce
                }
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        if (!response.ok) {
                            throw new Error(data && data.message ? data.message : "HTTP " + response.status);
                        }
                        return data;
                    });
                })
                .then(function (data) {
                    if (!data || !Array.isArray(data.items) || !data.items.length) {
                        throw new Error("Invalid payload");
                    }
                    memoryCache[platform] = data;
                    if (currentPlatform === platform) {
                        render(data, "已获取最新数据");
                    }
                    return data;
                });
        }

        tabs.forEach(function (tab, index) {
            tab.addEventListener("click", function () {
                load(tab.dataset.platform, false).catch(function () {});
            });
            tab.addEventListener("keydown", function (event) {
                if (event.key !== "ArrowLeft" && event.key !== "ArrowRight") {
                    return;
                }
                event.preventDefault();
                var direction = event.key === "ArrowRight" ? 1 : -1;
                var next = (index + direction + tabs.length) % tabs.length;
                selectTab(tabs[next].dataset.platform, true);
                load(tabs[next].dataset.platform, false).catch(function () {});
            });
        });

        retry.addEventListener("click", function () {
            load(currentPlatform, true).catch(function () {});
        });

        if (refresh) {
            refresh.addEventListener("click", function () {
                var now = Date.now();
                if (now < refreshCooldownUntil || refresh.disabled) {
                    return;
                }
                refreshCooldownUntil = now + (options.adminRefresh ? 20000 : 5000);
                setRefreshBusy(true);
                var action = options.adminRefresh
                    ? forceRefresh(currentPlatform)
                    : load(currentPlatform, true);
                action
                    .catch(function (error) {
                        showError(error && error.message ? error.message : options.errorText);
                    })
                    .finally(function () {
                        setRefreshBusy(false);
                    });
            });
        }

        load(currentPlatform, false).catch(function () {});
    }

    afterPageLoad(function () {
        instances.forEach(init);
    });
})();
