</main>
<footer class="footer">
    <div class="container">
        <small>Smart Travel &amp; Trip Planner &mdash; Secure PHP + PDO Final Project</small>
    </div>
</footer>
<script>
(() => {
    "use strict";

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const getCsrfToken = () => (csrfMeta ? csrfMeta.getAttribute("content") || "" : "");

    async function apiRequest(url, method = "GET", body = null) {
        const headers = {
            "Accept": "application/json",
            "X-CSRF-Token": getCsrfToken(),
        };
        const jwt = localStorage.getItem("smart_travel_jwt");
        if (jwt) {
            headers["Authorization"] = `Bearer ${jwt}`;
        }
        const options = { method, headers, credentials: "same-origin" };
        if (body !== null) {
            headers["Content-Type"] = "application/json";
            options.body = JSON.stringify(body);
        }

        const res = await fetch(url, options);
        const data = await res.json().catch(() => ({
            success: false,
            message: `Unexpected response (${res.status})`,
        }));
        if (!res.ok || !data.success) {
            const detail = data.errors ? " " + Object.values(data.errors).join(" ") : "";
            throw new Error((data.message || "Request failed.") + detail);
        }
        return data;
    }

    function showAlert(el, message, isError = false) {
        if (!el) return;
        el.textContent = message;
        el.className = `alert ${isError ? "alert-error" : "alert-success"}`;
        el.classList.remove("hidden");
    }

    window.SmartTravel = { apiRequest, showAlert };

    // -------------------------------------------------------------------------
    // Auth Forms (Login / Register / Logout)
    // -------------------------------------------------------------------------
    const loginForm = document.getElementById("loginForm");
    if (loginForm) {
        loginForm.addEventListener("submit", async (e) => {
            e.preventDefault();
            const alertEl = document.getElementById("authAlert");
            try {
                const payload = {
                    email: document.getElementById("email").value.trim(),
                    password: document.getElementById("password").value,
                };
                const res = await apiRequest("/api/auth/login", "POST", payload);
                if (res.data && res.data.token) {
                    localStorage.setItem("smart_travel_jwt", res.data.token);
                }
                window.location.href = "/places";
            } catch (err) {
                showAlert(alertEl, err.message, true);
            }
        });
    }

    const registerForm = document.getElementById("registerForm");
    if (registerForm) {
        registerForm.addEventListener("submit", async (e) => {
            e.preventDefault();
            const alertEl = document.getElementById("authAlert");
            try {
                const payload = {
                    name: document.getElementById("name").value.trim(),
                    email: document.getElementById("email").value.trim(),
                    password: document.getElementById("password").value,
                };
                const res = await apiRequest("/api/auth/register", "POST", payload);
                if (res.data && res.data.token) {
                    localStorage.setItem("smart_travel_jwt", res.data.token);
                }
                window.location.href = "/places";
            } catch (err) {
                showAlert(alertEl, err.message, true);
            }
        });
    }

    const logoutBtn = document.getElementById("logoutBtn");
    if (logoutBtn) {
        logoutBtn.addEventListener("click", async () => {
            try {
                await apiRequest("/api/auth/logout", "POST");
            } catch (_) {
                // Ignore logout errors
            }
            localStorage.removeItem("smart_travel_jwt");
            window.location.href = "/login";
        });
    }

    // -------------------------------------------------------------------------
    // Member 3 UI: Place Discovery, Saved Places CRUD, & Reviews CRUD
    // -------------------------------------------------------------------------
    const discoverForm = document.getElementById("discoverForm");
    if (!discoverForm) return;

    const globalAlert = document.getElementById("globalAlert");
    const userMeta = document.getElementById("currentUserMeta");
    const currentUserId = Number(userMeta?.dataset.userId || 0);
    const currentUserRole = userMeta?.dataset.userRole || "Traveler";

    let selectedPlace = null;

    function canModify(ownerId) {
        return Number(ownerId) === currentUserId || currentUserRole === "Admin";
    }

    // 1. Discover External Places
    discoverForm.addEventListener("submit", async (e) => {
        e.preventDefault();
        const q = document.getElementById("discoverQuery").value.trim();
        const btn = document.getElementById("discoverBtn");
        const container = document.getElementById("discoverResults");
        container.textContent = "Searching external API...";
        btn.disabled = true;

        try {
            const res = await apiRequest(`/api/places/discover?q=${encodeURIComponent(q)}&limit=6`);
            const items = res.data.results || [];
            container.innerHTML = "";

            if (items.length === 0) {
                const empty = document.createElement("p");
                empty.className = "muted";
                empty.textContent = "No matching places found from external API.";
                container.appendChild(empty);
                return;
            }

            items.forEach((item) => {
                const card = document.createElement("div");
                card.className = "discover-item";

                const badge = document.createElement("span");
                badge.className = "badge";
                badge.textContent = item.category || "destination";

                const title = document.createElement("h3");
                title.style.margin = "0.4rem 0 0.2rem";
                title.textContent = item.name;

                const loc = document.createElement("p");
                loc.className = "muted";
                loc.textContent = [item.city, item.country_name, item.country_code ? `(${item.country_code})` : ""]
                    .filter(Boolean)
                    .join(", ");

                const extra = document.createElement("p");
                extra.className = "muted";
                const cap = item.country_info?.capital ? `Capital: ${item.country_info.capital}` : "";
                const cur = item.currency_code ? `Currency: ${item.currency_code}` : "";
                extra.textContent = [cap, cur].filter(Boolean).join(" • ");

                const notesInput = document.createElement("input");
                notesInput.type = "text";
                notesInput.placeholder = "Optional travel note before saving...";
                notesInput.maxLength = 300;
                notesInput.style.margin = "0.5rem 0";

                const saveBtn = document.createElement("button");
                saveBtn.type = "button";
                saveBtn.className = "btn btn-primary btn-sm";
                saveBtn.textContent = "+ Save Place";
                saveBtn.addEventListener("click", async () => {
                    try {
                        const created = await apiRequest("/api/places", "POST", {
                            external_place_id: item.external_place_id,
                            name: item.name,
                            category: item.category,
                            country_name: item.country_name,
                            country_code: item.country_code,
                            city: item.city,
                            address: item.address,
                            latitude: item.latitude,
                            longitude: item.longitude,
                            currency_code: item.currency_code,
                            travel_notes: notesInput.value.trim(),
                        });
                        showAlert(globalAlert, `Saved "${created.data.name}"!`);
                        await loadSavedPlaces(created.data.id);
                    } catch (err) {
                        showAlert(globalAlert, err.message, true);
                    }
                });

                card.append(badge, title, loc, extra, notesInput, saveBtn);
                container.appendChild(card);
            });
        } catch (err) {
            container.textContent = "";
            showAlert(globalAlert, err.message, true);
        } finally {
            btn.disabled = false;
        }
    });

    // 2. Load Saved Places List
    const filterMineCheckbox = document.getElementById("filterMineOnly");
    filterMineCheckbox.addEventListener("change", () => loadSavedPlaces(selectedPlace?.id || null));

    async function loadSavedPlaces(autoSelectId = null) {
        const listEl = document.getElementById("savedPlacesList");
        const mineParam = filterMineCheckbox.checked ? "?mine=1" : "";
        try {
            const res = await apiRequest(`/api/places${mineParam}`);
            const places = res.data || [];
            listEl.innerHTML = "";

            if (places.length === 0) {
                const p = document.createElement("p");
                p.className = "muted";
                p.textContent = "No saved places yet. Search above and save one!";
                listEl.appendChild(p);
                return;
            }

            places.forEach((place) => {
                const item = document.createElement("div");
                item.className = "place-item" + (Number(place.id) === Number(autoSelectId) ? " selected" : "");

                const title = document.createElement("strong");
                title.textContent = `${place.name} (${place.country_name})`;

                const meta = document.createElement("p");
                meta.className = "muted";
                meta.textContent = `★ ${place.average_rating} (${place.review_count} reviews) • Saved by ${place.saved_by_name}`;

                item.append(title, meta);
                item.addEventListener("click", () => selectPlace(place.id));
                listEl.appendChild(item);
            });

            if (autoSelectId) {
                await selectPlace(autoSelectId);
            }
        } catch (err) {
            showAlert(globalAlert, err.message, true);
        }
    }

    // 3. Select Place & Load Relational Reviews
    async function selectPlace(placeId) {
        try {
            const res = await apiRequest(`/api/places/${placeId}`);
            selectedPlace = res.data;

            document.getElementById("placeDetailEmpty").classList.add("hidden");
            document.getElementById("placeDetailPanel").classList.remove("hidden");
            document.getElementById("editPlaceForm").classList.add("hidden");
            resetReviewForm();

            document.getElementById("detailCategory").textContent = selectedPlace.category;
            document.getElementById("detailName").textContent = selectedPlace.name;
            document.getElementById("detailLocation").textContent = [
                selectedPlace.city,
                selectedPlace.country_name,
                selectedPlace.address ? `— ${selectedPlace.address}` : "",
            ].filter(Boolean).join(", ");

            document.getElementById("detailCoords").textContent =
                selectedPlace.latitude && selectedPlace.longitude
                    ? `${selectedPlace.latitude}, ${selectedPlace.longitude}`
                    : "N/A";
            document.getElementById("detailCurrency").textContent = selectedPlace.currency_code || "N/A";
            document.getElementById("detailRating").textContent =
                `★ ${selectedPlace.average_rating} / 5 (${selectedPlace.review_count} reviews)`;
            document.getElementById("detailNotes").textContent = selectedPlace.travel_notes || "No notes added.";

            const ownerActions = document.getElementById("detailOwnerActions");
            if (canModify(selectedPlace.user_id)) {
                ownerActions.classList.remove("hidden");
            } else {
                ownerActions.classList.add("hidden");
            }

            renderReviews(selectedPlace.reviews || []);
        } catch (err) {
            showAlert(globalAlert, err.message, true);
        }
    }

    function renderReviews(reviews) {
        const container = document.getElementById("reviewsList");
        container.innerHTML = "";

        if (reviews.length === 0) {
            const p = document.createElement("p");
            p.className = "muted";
            p.textContent = "No reviews yet. Be the first to review this place!";
            container.appendChild(p);
            return;
        }

        reviews.forEach((rev) => {
            const card = document.createElement("div");
            card.className = "review-item";

            const header = document.createElement("div");
            header.className = "section-title-row";

            const heading = document.createElement("strong");
            heading.textContent = `${"★".repeat(Number(rev.rating))} ${rev.title}`;
            header.appendChild(heading);

            if (canModify(rev.user_id)) {
                const actions = document.createElement("div");
                actions.className = "btn-row";

                const editBtn = document.createElement("button");
                editBtn.type = "button";
                editBtn.className = "btn btn-outline btn-sm";
                editBtn.textContent = "Edit";
                editBtn.addEventListener("click", () => startReviewEdit(rev));

                const delBtn = document.createElement("button");
                delBtn.type = "button";
                delBtn.className = "btn btn-danger btn-sm";
                delBtn.textContent = "Delete";
                delBtn.addEventListener("click", async () => {
                    if (!confirm("Delete this review?")) return;
                    try {
                        await apiRequest(`/api/reviews/${rev.id}`, "DELETE");
                        showAlert(globalAlert, "Review deleted.");
                        await loadSavedPlaces(selectedPlace.id);
                    } catch (err) {
                        showAlert(globalAlert, err.message, true);
                    }
                });

                actions.append(editBtn, delBtn);
                header.appendChild(actions);
            }

            const body = document.createElement("p");
            body.className = "notes-text";
            body.textContent = rev.comment;

            const footer = document.createElement("p");
            footer.className = "muted";
            footer.textContent = `By ${rev.reviewer_name}` + (rev.visit_date ? ` • Visited ${rev.visit_date}` : "");

            card.append(header, body, footer);
            container.appendChild(card);
        });
    }

    // Edit & Delete Saved Place Handlers
    document.getElementById("editPlaceBtn").addEventListener("click", () => {
        if (!selectedPlace) return;
        document.getElementById("editPlaceName").value = selectedPlace.name;
        document.getElementById("editPlaceCategory").value = selectedPlace.category;
        document.getElementById("editPlaceNotes").value = selectedPlace.travel_notes || "";
        document.getElementById("editPlaceForm").classList.remove("hidden");
    });

    document.getElementById("cancelEditPlaceBtn").addEventListener("click", () => {
        document.getElementById("editPlaceForm").classList.add("hidden");
    });

    document.getElementById("editPlaceForm").addEventListener("submit", async (e) => {
        e.preventDefault();
        if (!selectedPlace) return;
        try {
            await apiRequest(`/api/places/${selectedPlace.id}`, "PUT", {
                name: document.getElementById("editPlaceName").value.trim(),
                category: document.getElementById("editPlaceCategory").value.trim(),
                travel_notes: document.getElementById("editPlaceNotes").value.trim(),
            });
            showAlert(globalAlert, "Saved place updated.");
            await loadSavedPlaces(selectedPlace.id);
        } catch (err) {
            showAlert(globalAlert, err.message, true);
        }
    });

    document.getElementById("deletePlaceBtn").addEventListener("click", async () => {
        if (!selectedPlace || !confirm(`Delete "${selectedPlace.name}" and all its reviews?`)) return;
        try {
            await apiRequest(`/api/places/${selectedPlace.id}`, "DELETE");
            selectedPlace = null;
            document.getElementById("placeDetailPanel").classList.add("hidden");
            document.getElementById("placeDetailEmpty").classList.remove("hidden");
            showAlert(globalAlert, "Saved place deleted.");
            await loadSavedPlaces();
        } catch (err) {
            showAlert(globalAlert, err.message, true);
        }
    });

    // Submit & Edit Review Handlers
    function startReviewEdit(rev) {
        document.getElementById("editingReviewId").value = rev.id;
        document.getElementById("reviewFormTitle").textContent = "Edit Your Review";
        document.getElementById("reviewRating").value = String(rev.rating);
        document.getElementById("reviewVisitDate").value = rev.visit_date || "";
        document.getElementById("reviewTitle").value = rev.title;
        document.getElementById("reviewComment").value = rev.comment;
        document.getElementById("submitReviewBtn").textContent = "Update Review";
        document.getElementById("cancelReviewEditBtn").classList.remove("hidden");
    }

    function resetReviewForm() {
        document.getElementById("editingReviewId").value = "";
        document.getElementById("reviewFormTitle").textContent = "Write a Review";
        document.getElementById("reviewRating").value = "5";
        document.getElementById("reviewVisitDate").value = "";
        document.getElementById("reviewTitle").value = "";
        document.getElementById("reviewComment").value = "";
        document.getElementById("submitReviewBtn").textContent = "Submit Review";
        document.getElementById("cancelReviewEditBtn").classList.add("hidden");
    }

    document.getElementById("cancelReviewEditBtn").addEventListener("click", resetReviewForm);

    document.getElementById("reviewForm").addEventListener("submit", async (e) => {
        e.preventDefault();
        if (!selectedPlace) return;
        const editingId = document.getElementById("editingReviewId").value;
        const payload = {
            saved_place_id: selectedPlace.id,
            rating: Number(document.getElementById("reviewRating").value),
            visit_date: document.getElementById("reviewVisitDate").value || null,
            title: document.getElementById("reviewTitle").value.trim(),
            comment: document.getElementById("reviewComment").value.trim(),
        };

        try {
            if (editingId) {
                await apiRequest(`/api/reviews/${editingId}`, "PUT", payload);
                showAlert(globalAlert, "Review updated successfully.");
            } else {
                await apiRequest("/api/places/review", "POST", payload);
                showAlert(globalAlert, "Review submitted successfully.");
            }
            resetReviewForm();
            await loadSavedPlaces(selectedPlace.id);
        } catch (err) {
            showAlert(globalAlert, err.message, true);
        }
    });

    loadSavedPlaces(1);
})();

</script>
</body>
</html>
