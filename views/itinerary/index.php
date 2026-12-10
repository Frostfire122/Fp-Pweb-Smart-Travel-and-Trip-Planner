<?php
/** @var array $currentUser */
/** @var int|null $initialTripId */
require_once __DIR__ . '/../../models/Trip.php';

$pageTitle = 'My Trips & Itinerary — Smart Travel';
$coverPaletteJson = json_encode(Trip::COVER_PALETTE, JSON_UNESCAPED_SLASHES) ?: '[]';
require __DIR__ . '/../layouts/header.php';
?>
<div id="itineraryMeta"
     data-initial-trip-id="<?= $initialTripId !== null ? (int) $initialTripId : '' ?>"
     data-cover-palette="<?= Validator::escapeHtml($coverPaletteJson) ?>"></div>

<div id="globalAlert" class="alert hidden"></div>

<!-- ======================================================================= -->
<!-- 1. MY TRIPS DASHBOARD                                                   -->
<!-- ======================================================================= -->
<section id="myTripsSection" class="<?= $initialTripId !== null ? 'hidden' : '' ?>">
    <div class="page-header">
        <h1>My Trips</h1>
    </div>

    <div class="trips-toolbar">
        <div class="pill-tabs" role="tablist" aria-label="Trip status">
            <button type="button" class="pill-tab active" data-status="upcoming">Upcoming</button>
            <button type="button" class="pill-tab" data-status="ongoing">Ongoing</button>
            <button type="button" class="pill-tab" data-status="past">Past</button>
        </div>
        <button type="button" id="openAddTripBtn" class="btn btn-primary">+ Add trip</button>
    </div>

    <div id="tripsLoading" class="card hidden">
        <p class="muted">Loading your trips...</p>
    </div>

    <div id="tripsEmptyState" class="empty-state-box hidden">
        <h3>Create Your First Trip Plan!</h3>
        <p class="muted" id="tripsEmptySubtitle">No trips found in this category yet.</p>
        <div style="margin-top: 1rem;">
            <button type="button" id="emptyAddTripBtn" class="btn btn-primary">+ Add trip</button>
        </div>
    </div>

    <div id="tripsGrid" class="trips-grid"></div>

    <div id="tripsPagination" class="pagination-bar hidden">
        <button type="button" id="prevPageBtn" class="btn btn-outline btn-sm">Previous</button>
        <span id="paginationInfo" class="muted"></span>
        <button type="button" id="nextPageBtn" class="btn btn-outline btn-sm">Next</button>
    </div>
</section>

<!-- ======================================================================= -->
<!-- 2. TRIP OVERVIEW & ITINERARY PLANNER                                    -->
<!-- ======================================================================= -->
<section id="tripOverviewSection" class="<?= $initialTripId === null ? 'hidden' : '' ?>">
    <div style="margin-bottom: 0.9rem;">
        <button type="button" id="backToTripsBtn" class="btn btn-outline btn-sm">&larr; Back to My Trips</button>
    </div>

    <div id="tripOverviewLoading" class="card hidden">
        <p class="muted">Loading trip itinerary...</p>
    </div>

    <div id="tripOverviewContent" class="hidden">
        <div id="tripBanner" class="trip-banner">
            <div class="trip-banner-content">
                <div>
                    <h1 id="overviewTitle"></h1>
                    <p id="overviewLocation" class="muted"></p>
                    <p id="overviewDesc" class="trip-banner-desc hidden"></p>
                </div>
                <div class="trip-banner-right">
                    <span id="overviewDateRange" class="date-pill"></span>
                    <div class="btn-row">
                        <button type="button" id="editCurrentTripBtn" class="btn btn-outline btn-sm">Edit Trip</button>
                        <button type="button" id="deleteCurrentTripBtn" class="btn btn-danger btn-sm">Delete Trip</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Weather Forecast Strip (Open-Meteo API) -->
        <div id="tripWeatherBar" class="weather-strip hidden">
            <div class="weather-strip-header">
                <strong id="weatherLocationTitle">Weather Forecast</strong>
                <span id="weatherNote" class="muted"></span>
            </div>
            <div id="weatherDaysRow" class="weather-days-row"></div>
        </div>

        <!-- Day Navigation & Add Destination -->
        <div class="trips-toolbar">
            <div id="dayTabsContainer" class="pill-tabs" role="tablist" aria-label="Itinerary days"></div>
            <button type="button" id="openAddDestBtn" class="btn btn-primary">+ Add Destination</button>
        </div>

        <h2 id="selectedDayHeading" style="margin: 0.25rem 0 0.75rem;"></h2>

        <!-- Day View: Scheduled + Time Not Set -->
        <div id="dayItemsView">
            <div id="scheduledSection">
                <div id="scheduledList"></div>
            </div>
            <div id="timeNotSetSection" class="hidden">
                <h3 class="itinerary-section-title">Time Not Set</h3>
                <div id="timeNotSetList"></div>
            </div>
            <div id="dayEmptyState" class="empty-state-box hidden" style="padding: 2.25rem 1rem;">
                <p class="muted">No destinations planned for this day yet.</p>
            </div>
        </div>

        <!-- Unscheduled View -->
        <div id="unscheduledView" class="hidden">
            <div id="unscheduledList"></div>
            <div id="unscheduledEmptyState" class="empty-state-box hidden" style="padding: 2.25rem 1rem;">
                <p class="muted">No unscheduled destinations. Destinations added without a date appear here.</p>
            </div>
        </div>
    </div>
</section>

<!-- ======================================================================= -->
<!-- MODAL 1: ADD / EDIT TRIP                                                -->
<!-- ======================================================================= -->
<div id="tripModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="tripModalTitle">
    <div class="modal-card">
        <div class="modal-header">
            <h2 id="tripModalTitle">Add Trip</h2>
            <button type="button" class="modal-close" data-close-modal="tripModal" aria-label="Close">&times;</button>
        </div>
        <div id="tripModalAlert" class="alert hidden"></div>
        <form id="tripForm">
            <input type="hidden" id="tripFormId" value="">
            <div class="form-group">
                <label for="tripTitle">Trip Name *</label>
                <input type="text" id="tripTitle" required minlength="2" maxlength="150" placeholder="e.g. Yogyakarta Heritage Escape">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="tripStartDate">Start Date *</label>
                    <input type="date" id="tripStartDate" required>
                </div>
                <div class="form-group">
                    <label for="tripEndDate">End Date *</label>
                    <input type="date" id="tripEndDate" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="tripCity">City *</label>
                    <input type="text" id="tripCity" required minlength="2" maxlength="100" placeholder="e.g. Yogyakarta">
                </div>
                <div class="form-group">
                    <label for="tripCountry">Country *</label>
                    <input type="text" id="tripCountry" required minlength="2" maxlength="100" placeholder="e.g. Indonesia">
                </div>
            </div>
            <div class="form-group">
                <label for="tripDescription">Description (Optional)</label>
                <textarea id="tripDescription" rows="2" maxlength="2000" placeholder="Brief notes about this trip..."></textarea>
            </div>
            <div class="form-group">
                <label for="tripCoverImage">Cover Image URL (Optional)</label>
                <input type="url" id="tripCoverImage" maxlength="255" placeholder="https://...">
            </div>
            <div class="form-group">
                <label>Cover Color (Auto-selected if unchanged)</label>
                <div id="tripColorSwatches" class="color-swatches"></div>
                <input type="hidden" id="tripCoverColor" value="">
            </div>
            <div class="btn-row" style="justify-content: flex-end; margin-top: 1rem;">
                <button type="button" class="btn btn-outline" data-close-modal="tripModal">Cancel</button>
                <button type="submit" id="tripSubmitBtn" class="btn btn-primary">Create Trip</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================================= -->
<!-- MODAL 2: ADD DESTINATION (2-STEP)                                       -->
<!-- ======================================================================= -->
<div id="addDestModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="addDestTitle">
    <div class="modal-card modal-lg">
        <div class="modal-header">
            <h2 id="addDestTitle">Add Destination</h2>
            <button type="button" class="modal-close" data-close-modal="addDestModal" aria-label="Close">&times;</button>
        </div>
        <div id="addDestAlert" class="alert hidden"></div>

        <!-- Step 1: Search & Select Destination (Max 1) -->
        <div id="addDestStep1">
            <form id="destSearchForm" class="search-bar">
                <input type="text" id="destSearchInput" maxlength="120"
                       placeholder="Search Destination (filters Saved Places & searches external places)...">
                <button type="submit" id="destSearchBtn" class="btn btn-outline">Search</button>
            </form>

            <div id="savedPlacesSection">
                <h3 style="margin: 0.4rem 0; font-size: 1rem;">Saved Places</h3>
                <div id="destSavedGrid" class="dest-select-grid"></div>
            </div>

            <div id="externalPlacesSection" class="hidden">
                <h3 style="margin: 0.75rem 0 0.4rem; font-size: 1rem;">Search Results</h3>
                <div id="destExternalGrid" class="dest-select-grid"></div>
            </div>

            <div class="btn-row" style="justify-content: space-between; margin-top: 1rem;">
                <button type="button" class="btn btn-outline" data-close-modal="addDestModal">Cancel</button>
                <button type="button" id="destNextBtn" class="btn btn-primary" disabled>Next</button>
            </div>
        </div>

        <!-- Step 2: Destination Details -->
        <form id="addDestStep2" class="hidden">
            <div class="dest-detail-split">
                <div class="dest-preview-card">
                    <div class="dest-preview-cover" id="step2PreviewCover"></div>
                    <div class="dest-preview-body">
                        <h4 id="step2PreviewName" style="margin: 0 0 0.2rem;"></h4>
                        <p id="step2PreviewLocation" class="muted" style="font-size: 0.82rem;"></p>
                    </div>
                </div>
                <div>
                    <div class="form-group">
                        <label for="addItemDate">Visit Date (Optional)</label>
                        <select id="addItemDate"></select>
                    </div>
                    <div class="form-group">
                        <label for="addItemTime">Start Time (Optional)</label>
                        <input type="time" id="addItemTime">
                    </div>
                    <div class="form-group">
                        <label for="addItemNote">Note (Optional)</label>
                        <textarea id="addItemNote" rows="4" maxlength="2000" placeholder="Add reminders, tickets, or tips..."></textarea>
                    </div>
                </div>
            </div>
            <div class="btn-row" style="justify-content: space-between; margin-top: 1rem;">
                <button type="button" id="destBackBtn" class="btn btn-outline">Back</button>
                <button type="submit" id="destSaveBtn" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================================= -->
<!-- MODAL 3: EDIT ITINERARY ITEM                                            -->
<!-- ======================================================================= -->
<div id="editItemModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="editItemTitle">
    <div class="modal-card modal-lg">
        <div class="modal-header">
            <h2 id="editItemTitle">Edit Itinerary</h2>
            <button type="button" class="modal-close" data-close-modal="editItemModal" aria-label="Close">&times;</button>
        </div>
        <div id="editItemAlert" class="alert hidden"></div>
        <form id="editItemForm">
            <input type="hidden" id="editItemId" value="">
            <div class="dest-detail-split">
                <div class="dest-preview-card">
                    <div class="dest-preview-cover" id="editPreviewCover"></div>
                    <div class="dest-preview-body">
                        <h4 id="editPreviewName" style="margin: 0 0 0.2rem;"></h4>
                        <p id="editPreviewLocation" class="muted" style="font-size: 0.82rem;"></p>
                    </div>
                </div>
                <div>
                    <div class="form-group">
                        <label for="editItemDate">Visit Date (Optional)</label>
                        <select id="editItemDate"></select>
                    </div>
                    <div class="form-group">
                        <label for="editItemTime">Start Time (Optional)</label>
                        <input type="time" id="editItemTime">
                    </div>
                    <div class="form-group">
                        <label for="editItemNote">Note (Optional)</label>
                        <textarea id="editItemNote" rows="4" maxlength="2000" placeholder="Add reminders, tickets, or tips..."></textarea>
                    </div>
                </div>
            </div>
            <div class="btn-row" style="justify-content: flex-end; margin-top: 1rem;">
                <button type="button" class="btn btn-outline" data-close-modal="editItemModal">Cancel</button>
                <button type="submit" id="editItemSaveBtn" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    "use strict";

    const metaEl = document.getElementById("itineraryMeta");
    if (!metaEl || !window.SmartTravel) {
        return;
    }

    const { apiRequest, showAlert } = window.SmartTravel;
    const globalAlert = document.getElementById("globalAlert");

    const coverPalette = (() => {
        try {
            const parsed = JSON.parse(metaEl.dataset.coverPalette || "[]");
            return Array.isArray(parsed) && parsed.length > 0
                ? parsed
                : ["#FFE0E0", "#E0F2FE", "#DCFCE7", "#FEF3C7", "#F3E8FF", "#FCE7F3"];
        } catch (_) {
            return ["#FFE0E0", "#E0F2FE", "#DCFCE7", "#FEF3C7", "#F3E8FF", "#FCE7F3"];
        }
    })();

    const state = {
        status: "upcoming",
        page: 1,
        perPage: 6,
        totalPages: 1,
        currentTrip: null,
        days: [],
        items: [],
        activeDay: null, // YYYY-MM-DD or "unscheduled"
        savedPlaces: [],
        externalPlaces: [],
        selectedDest: null, // { source: 'saved'|'external', saved_place_id, activity_title, location_name }
    };

    // Sections
    const myTripsSection = document.getElementById("myTripsSection");
    const tripOverviewSection = document.getElementById("tripOverviewSection");
    const tripsLoading = document.getElementById("tripsLoading");
    const tripsEmptyState = document.getElementById("tripsEmptyState");
    const tripsEmptySubtitle = document.getElementById("tripsEmptySubtitle");
    const tripsGrid = document.getElementById("tripsGrid");
    const tripsPagination = document.getElementById("tripsPagination");
    const paginationInfo = document.getElementById("paginationInfo");
    const prevPageBtn = document.getElementById("prevPageBtn");
    const nextPageBtn = document.getElementById("nextPageBtn");

    // Overview elements
    const tripOverviewLoading = document.getElementById("tripOverviewLoading");
    const tripOverviewContent = document.getElementById("tripOverviewContent");
    const tripBanner = document.getElementById("tripBanner");
    const overviewTitle = document.getElementById("overviewTitle");
    const overviewLocation = document.getElementById("overviewLocation");
    const overviewDesc = document.getElementById("overviewDesc");
    const overviewDateRange = document.getElementById("overviewDateRange");
    const tripWeatherBar = document.getElementById("tripWeatherBar");
    const weatherLocationTitle = document.getElementById("weatherLocationTitle");
    const weatherNote = document.getElementById("weatherNote");
    const weatherDaysRow = document.getElementById("weatherDaysRow");
    const dayTabsContainer = document.getElementById("dayTabsContainer");
    const selectedDayHeading = document.getElementById("selectedDayHeading");
    const dayItemsView = document.getElementById("dayItemsView");
    const scheduledList = document.getElementById("scheduledList");
    const timeNotSetSection = document.getElementById("timeNotSetSection");
    const timeNotSetList = document.getElementById("timeNotSetList");
    const dayEmptyState = document.getElementById("dayEmptyState");
    const unscheduledView = document.getElementById("unscheduledView");
    const unscheduledList = document.getElementById("unscheduledList");
    const unscheduledEmptyState = document.getElementById("unscheduledEmptyState");

    // Trip Modal elements
    const tripModal = document.getElementById("tripModal");
    const tripModalTitle = document.getElementById("tripModalTitle");
    const tripModalAlert = document.getElementById("tripModalAlert");
    const tripForm = document.getElementById("tripForm");
    const tripFormId = document.getElementById("tripFormId");
    const tripTitle = document.getElementById("tripTitle");
    const tripStartDate = document.getElementById("tripStartDate");
    const tripEndDate = document.getElementById("tripEndDate");
    const tripCity = document.getElementById("tripCity");
    const tripCountry = document.getElementById("tripCountry");
    const tripDescription = document.getElementById("tripDescription");
    const tripCoverImage = document.getElementById("tripCoverImage");
    const tripCoverColor = document.getElementById("tripCoverColor");
    const tripColorSwatches = document.getElementById("tripColorSwatches");
    const tripSubmitBtn = document.getElementById("tripSubmitBtn");

    // Add Destination Modal elements
    const addDestModal = document.getElementById("addDestModal");
    const addDestAlert = document.getElementById("addDestAlert");
    const addDestStep1 = document.getElementById("addDestStep1");
    const addDestStep2 = document.getElementById("addDestStep2");
    const destSearchForm = document.getElementById("destSearchForm");
    const destSearchInput = document.getElementById("destSearchInput");
    const destSavedGrid = document.getElementById("destSavedGrid");
    const externalPlacesSection = document.getElementById("externalPlacesSection");
    const destExternalGrid = document.getElementById("destExternalGrid");
    const destNextBtn = document.getElementById("destNextBtn");
    const destBackBtn = document.getElementById("destBackBtn");
    const step2PreviewName = document.getElementById("step2PreviewName");
    const step2PreviewLocation = document.getElementById("step2PreviewLocation");
    const addItemDate = document.getElementById("addItemDate");
    const addItemTime = document.getElementById("addItemTime");
    const addItemNote = document.getElementById("addItemNote");

    // Edit Item Modal elements
    const editItemModal = document.getElementById("editItemModal");
    const editItemAlert = document.getElementById("editItemAlert");
    const editItemForm = document.getElementById("editItemForm");
    const editItemId = document.getElementById("editItemId");
    const editPreviewName = document.getElementById("editPreviewName");
    const editPreviewLocation = document.getElementById("editPreviewLocation");
    const editItemDate = document.getElementById("editItemDate");
    const editItemTime = document.getElementById("editItemTime");
    const editItemNote = document.getElementById("editItemNote");

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------
    function formatShortRange(startStr, endStr) {
        const fmt = (dStr) => {
            const parts = (dStr || "").split("-");
            if (parts.length !== 3) return dStr || "";
            return `${parts[2]}/${parts[1]}/${parts[0].slice(2)}`;
        };
        const endFull = (() => {
            const parts = (endStr || "").split("-");
            if (parts.length !== 3) return endStr || "";
            return `${parts[2]}/${parts[1]}/${parts[0]}`;
        })();
        return `${fmt(startStr)} - ${endFull}`;
    }

    function formatDisplayTime(timeStr) {
        if (!timeStr) return "";
        const parts = String(timeStr).split(":");
        return parts.length >= 2 ? `${parts[0]}.${parts[1]}` : timeStr;
    }

    function formatTimeInput(timeStr) {
        if (!timeStr) return "";
        return String(timeStr).slice(0, 5);
    }

    function hideAlert(el) {
        if (el) el.classList.add("hidden");
    }

    function openModal(modal) {
        modal.classList.remove("hidden");
    }

    function closeModal(modal) {
        modal.classList.add("hidden");
    }

    document.querySelectorAll("[data-close-modal]").forEach((btn) => {
        btn.addEventListener("click", () => {
            const target = document.getElementById(btn.getAttribute("data-close-modal"));
            if (target) closeModal(target);
        });
    });

    [tripModal, addDestModal, editItemModal].forEach((backdrop) => {
        backdrop.addEventListener("click", (e) => {
            if (e.target === backdrop) closeModal(backdrop);
        });
    });

    function renderColorSwatches(selectedColor) {
        tripColorSwatches.innerHTML = "";
        coverPalette.forEach((hex) => {
            const swatch = document.createElement("button");
            swatch.type = "button";
            swatch.className = "color-swatch" + (selectedColor === hex ? " selected" : "");
            swatch.style.backgroundColor = hex;
            swatch.title = hex;
            swatch.addEventListener("click", () => {
                tripCoverColor.value = hex;
                renderColorSwatches(hex);
            });
            tripColorSwatches.appendChild(swatch);
        });
    }

    function populateDateSelect(selectEl, selectedDate = "") {
        selectEl.innerHTML = "";
        const unschedOpt = document.createElement("option");
        unschedOpt.value = "";
        unschedOpt.textContent = "Unscheduled (No date)";
        selectEl.appendChild(unschedOpt);

        state.days.forEach((day) => {
            const opt = document.createElement("option");
            opt.value = day.date;
            opt.textContent = `${day.label} — ${day.formatted_date}`;
            selectEl.appendChild(opt);
        });

        selectEl.value = selectedDate || "";
    }

    // -------------------------------------------------------------------------
    // My Trips Dashboard
    // -------------------------------------------------------------------------
    async function loadTrips() {
        hideAlert(globalAlert);
        tripsLoading.classList.remove("hidden");
        tripsEmptyState.classList.add("hidden");
        tripsGrid.innerHTML = "";
        tripsPagination.classList.add("hidden");

        try {
            const url = `/api/trips?status=${encodeURIComponent(state.status)}&page=${state.page}&per_page=${state.perPage}`;
            const res = await apiRequest(url);
            const { trips, pagination } = res.data;

            state.totalPages = pagination.total_pages || 1;
            tripsLoading.classList.add("hidden");

            if (!trips || trips.length === 0) {
                const labelMap = {
                    upcoming: "You have no upcoming trips.",
                    ongoing: "You have no ongoing trips right now.",
                    past: "You have no past trips recorded.",
                };
                tripsEmptySubtitle.textContent = labelMap[state.status] || "No trips found.";
                tripsEmptyState.classList.remove("hidden");
                return;
            }

            renderTripsGrid(trips);

            if (state.totalPages > 1) {
                paginationInfo.textContent = `Page ${pagination.page} of ${state.totalPages}`;
                prevPageBtn.disabled = pagination.page <= 1;
                nextPageBtn.disabled = pagination.page >= state.totalPages;
                tripsPagination.classList.remove("hidden");
            }
        } catch (err) {
            tripsLoading.classList.add("hidden");
            showAlert(globalAlert, err.message, true);
        }
    }

    function renderTripsGrid(trips) {
        tripsGrid.innerHTML = "";
        trips.forEach((trip) => {
            const card = document.createElement("article");
            card.className = "trip-card";
            card.addEventListener("click", () => openTripOverview(trip.id));

            const cover = document.createElement("div");
            cover.className = "trip-card-cover";
            if (trip.cover_image) {
                cover.style.backgroundImage = `url("${trip.cover_image}")`;
            } else {
                cover.style.backgroundColor = trip.cover_color || coverPalette[0];
            }

            const actions = document.createElement("div");
            actions.className = "trip-card-actions";

            const editBtn = document.createElement("button");
            editBtn.type = "button";
            editBtn.className = "trip-card-action-btn";
            editBtn.textContent = "Edit";
            editBtn.addEventListener("click", (e) => {
                e.stopPropagation();
                openTripModal(trip);
            });

            const delBtn = document.createElement("button");
            delBtn.type = "button";
            delBtn.className = "trip-card-action-btn danger";
            delBtn.textContent = "Delete";
            delBtn.addEventListener("click", (e) => {
                e.stopPropagation();
                handleDeleteTrip(trip);
            });

            actions.append(editBtn, delBtn);
            cover.appendChild(actions);

            const body = document.createElement("div");
            body.className = "trip-card-body";

            const left = document.createElement("div");
            const titleEl = document.createElement("h3");
            titleEl.className = "trip-card-title";
            titleEl.textContent = trip.title;

            const locEl = document.createElement("p");
            locEl.className = "trip-card-location";
            locEl.textContent = `${trip.destination_city}, ${trip.destination_country}`;

            left.append(titleEl, locEl);

            const meta = document.createElement("div");
            meta.className = "trip-card-meta";

            const datePill = document.createElement("span");
            datePill.className = "date-pill";
            datePill.textContent = formatShortRange(trip.start_date, trip.end_date);

            const countEl = document.createElement("span");
            countEl.className = "trip-card-count";
            const cnt = Number(trip.destination_count || 0);
            countEl.textContent = `${cnt} destination${cnt === 1 ? "" : "s"}`;

            meta.append(datePill, countEl);
            body.append(left, meta);
            card.append(cover, body);
            tripsGrid.appendChild(card);
        });
    }

    document.querySelectorAll("#myTripsSection .pill-tab").forEach((tab) => {
        tab.addEventListener("click", () => {
            document.querySelectorAll("#myTripsSection .pill-tab").forEach((t) => t.classList.remove("active"));
            tab.classList.add("active");
            state.status = tab.dataset.status || "upcoming";
            state.page = 1;
            loadTrips();
        });
    });

    prevPageBtn.addEventListener("click", () => {
        if (state.page > 1) {
            state.page -= 1;
            loadTrips();
        }
    });

    nextPageBtn.addEventListener("click", () => {
        if (state.page < state.totalPages) {
            state.page += 1;
            loadTrips();
        }
    });

    // -------------------------------------------------------------------------
    // Create / Edit / Delete Trip
    // -------------------------------------------------------------------------
    function openTripModal(trip = null) {
        hideAlert(tripModalAlert);
        tripForm.reset();

        if (trip) {
            tripModalTitle.textContent = "Edit Trip";
            tripSubmitBtn.textContent = "Save Changes";
            tripFormId.value = String(trip.id);
            tripTitle.value = trip.title || "";
            tripStartDate.value = trip.start_date || "";
            tripEndDate.value = trip.end_date || "";
            tripCity.value = trip.destination_city || "";
            tripCountry.value = trip.destination_country || "";
            tripDescription.value = trip.description || "";
            tripCoverImage.value = trip.cover_image || "";
            const chosenColor = trip.cover_color || coverPalette[0];
            tripCoverColor.value = chosenColor;
            renderColorSwatches(chosenColor);
        } else {
            tripModalTitle.textContent = "Add Trip";
            tripSubmitBtn.textContent = "Create Trip";
            tripFormId.value = "";
            const randomColor = coverPalette[Math.floor(Math.random() * coverPalette.length)];
            tripCoverColor.value = randomColor;
            renderColorSwatches(randomColor);
        }

        openModal(tripModal);
    }

    document.getElementById("openAddTripBtn").addEventListener("click", () => openTripModal(null));
    document.getElementById("emptyAddTripBtn").addEventListener("click", () => openTripModal(null));

    tripForm.addEventListener("submit", async (e) => {
        e.preventDefault();
        hideAlert(tripModalAlert);

        if (tripEndDate.value && tripStartDate.value && tripEndDate.value < tripStartDate.value) {
            showAlert(tripModalAlert, "End date must not be earlier than start date.", true);
            return;
        }

        const payload = {
            title: tripTitle.value.trim(),
            start_date: tripStartDate.value,
            end_date: tripEndDate.value,
            destination_city: tripCity.value.trim(),
            destination_country: tripCountry.value.trim(),
            description: tripDescription.value.trim(),
            cover_image: tripCoverImage.value.trim(),
            cover_color: tripCoverColor.value,
        };

        const editingId = tripFormId.value;
        tripSubmitBtn.disabled = true;

        try {
            if (editingId) {
                await apiRequest(`/api/trips/${editingId}`, "PUT", payload);
                closeModal(tripModal);
                showAlert(globalAlert, "Trip updated successfully.");
                if (state.currentTrip && Number(state.currentTrip.id) === Number(editingId)) {
                    await openTripOverview(editingId);
                } else {
                    await loadTrips();
                }
            } else {
                const res = await apiRequest("/api/trips", "POST", payload);
                closeModal(tripModal);
                const createdId = res.data.trip.id;
                showAlert(globalAlert, "Trip created! Start planning your itinerary.");
                await openTripOverview(createdId);
            }
        } catch (err) {
            showAlert(tripModalAlert, err.message, true);
        } finally {
            tripSubmitBtn.disabled = false;
        }
    });

    async function handleDeleteTrip(trip) {
        if (!window.confirm(`Delete "${trip.title}" and all its itinerary items?`)) {
            return;
        }
        try {
            await apiRequest(`/api/trips/${trip.id}`, "DELETE", {});
            showAlert(globalAlert, "Trip deleted.");
            if (state.currentTrip && Number(state.currentTrip.id) === Number(trip.id)) {
                backToMyTrips();
            } else {
                await loadTrips();
            }
        } catch (err) {
            showAlert(globalAlert, err.message, true);
        }
    }

    // -------------------------------------------------------------------------
    // Trip Overview & Itinerary Planner
    // -------------------------------------------------------------------------
    async function openTripOverview(tripId, pushHistory = true) {
        myTripsSection.classList.add("hidden");
        tripOverviewSection.classList.remove("hidden");
        tripOverviewContent.classList.add("hidden");
        tripOverviewLoading.classList.remove("hidden");
        tripWeatherBar.classList.add("hidden");

        if (pushHistory) {
            window.history.pushState({ tripId }, "", `/itinerary/${tripId}`);
        }

        try {
            const res = await apiRequest(`/api/trips/${tripId}`);
            state.currentTrip = res.data.trip;
            state.days = res.data.days || [];
            state.items = res.data.items || [];

            if (!state.activeDay || (state.activeDay !== "unscheduled" && !state.days.some((d) => d.date === state.activeDay))) {
                state.activeDay = state.days.length > 0 ? state.days[0].date : "unscheduled";
            }

            renderTripOverview();
            tripOverviewLoading.classList.add("hidden");
            tripOverviewContent.classList.remove("hidden");

            loadWeather(tripId);
        } catch (err) {
            tripOverviewLoading.classList.add("hidden");
            showAlert(globalAlert, err.message, true);
        }
    }

    function backToMyTrips(pushHistory = true) {
        state.currentTrip = null;
        state.activeDay = null;
        tripOverviewSection.classList.add("hidden");
        myTripsSection.classList.remove("hidden");
        if (pushHistory) {
            window.history.pushState({}, "", "/itinerary");
        }
        loadTrips();
    }

    document.getElementById("backToTripsBtn").addEventListener("click", () => backToMyTrips(true));
    document.getElementById("editCurrentTripBtn").addEventListener("click", () => {
        if (state.currentTrip) openTripModal(state.currentTrip);
    });
    document.getElementById("deleteCurrentTripBtn").addEventListener("click", () => {
        if (state.currentTrip) handleDeleteTrip(state.currentTrip);
    });

    window.addEventListener("popstate", () => {
        const match = window.location.pathname.match(/^\/itinerary\/(\d+)$/);
        if (match) {
            openTripOverview(Number(match[1]), false);
        } else {
            backToMyTrips(false);
        }
    });

    function renderTripOverview() {
        const trip = state.currentTrip;
        if (!trip) return;

        tripBanner.classList.remove("has-image");
        tripBanner.style.backgroundImage = "";
        tripBanner.style.backgroundColor = "";

        if (trip.cover_image) {
            tripBanner.classList.add("has-image");
            tripBanner.style.backgroundImage = `url("${trip.cover_image}")`;
        } else {
            tripBanner.style.backgroundColor = trip.cover_color || "#e5e7eb";
        }

        overviewTitle.textContent = trip.title;
        overviewLocation.textContent = `${trip.destination_city}, ${trip.destination_country}`;
        overviewDateRange.textContent = formatShortRange(trip.start_date, trip.end_date);

        if (trip.description) {
            overviewDesc.textContent = trip.description;
            overviewDesc.classList.remove("hidden");
        } else {
            overviewDesc.classList.add("hidden");
        }

        renderDayTabs();
        renderItineraryForActiveDay();
    }

    function renderDayTabs() {
        dayTabsContainer.innerHTML = "";

        state.days.forEach((day) => {
            const btn = document.createElement("button");
            btn.type = "button";
            btn.className = "pill-tab" + (state.activeDay === day.date ? " active" : "");
            btn.textContent = day.label;
            btn.addEventListener("click", () => {
                state.activeDay = day.date;
                renderDayTabs();
                renderItineraryForActiveDay();
            });
            dayTabsContainer.appendChild(btn);
        });

        const unschedCount = state.items.filter((i) => !i.day_date).length;
        const unschedBtn = document.createElement("button");
        unschedBtn.type = "button";
        unschedBtn.className = "pill-tab" + (state.activeDay === "unscheduled" ? " active" : "");
        unschedBtn.textContent = unschedCount > 0 ? `Unscheduled (${unschedCount})` : "Unscheduled";
        unschedBtn.addEventListener("click", () => {
            state.activeDay = "unscheduled";
            renderDayTabs();
            renderItineraryForActiveDay();
        });
        dayTabsContainer.appendChild(unschedBtn);
    }

    function renderItineraryForActiveDay() {
        if (state.activeDay === "unscheduled") {
            selectedDayHeading.textContent = "Unscheduled Destinations";
            dayItemsView.classList.add("hidden");
            unscheduledView.classList.remove("hidden");

            const unscheduled = state.items.filter((i) => !i.day_date);
            unscheduledList.innerHTML = "";
            if (unscheduled.length === 0) {
                unscheduledEmptyState.classList.remove("hidden");
            } else {
                unscheduledEmptyState.classList.add("hidden");
                unscheduled.forEach((item) => unscheduledList.appendChild(createItineraryRow(item)));
            }
            return;
        }

        unscheduledView.classList.add("hidden");
        dayItemsView.classList.remove("hidden");

        const dayMeta = state.days.find((d) => d.date === state.activeDay);
        selectedDayHeading.textContent = dayMeta
            ? `${dayMeta.label} - ${dayMeta.formatted_date}`
            : state.activeDay;

        const dayItems = state.items.filter((i) => i.day_date === state.activeDay);
        const scheduled = dayItems
            .filter((i) => Boolean(i.start_time))
            .sort((a, b) => String(a.start_time).localeCompare(String(b.start_time)));
        const timeNotSet = dayItems.filter((i) => !i.start_time);

        scheduledList.innerHTML = "";
        timeNotSetList.innerHTML = "";

        if (dayItems.length === 0) {
            timeNotSetSection.classList.add("hidden");
            dayEmptyState.classList.remove("hidden");
            return;
        }

        dayEmptyState.classList.add("hidden");

        scheduled.forEach((item) => scheduledList.appendChild(createItineraryRow(item)));

        if (timeNotSet.length > 0) {
            timeNotSetSection.classList.remove("hidden");
            timeNotSet.forEach((item) => timeNotSetList.appendChild(createItineraryRow(item)));
        } else {
            timeNotSetSection.classList.add("hidden");
        }
    }

    function createItineraryRow(item) {
        const row = document.createElement("div");
        row.className = "itinerary-row";

        const left = document.createElement("div");
        left.className = "itinerary-row-left";

        const timeEl = document.createElement("div");
        if (item.start_time) {
            timeEl.className = "itinerary-time";
            timeEl.textContent = formatDisplayTime(item.start_time);
        } else {
            timeEl.className = "itinerary-time unset";
            timeEl.textContent = item.day_date ? "No time" : "Unscheduled";
        }

        const info = document.createElement("div");
        const title = document.createElement("h4");
        title.className = "itinerary-title";
        title.textContent = item.activity_title;
        info.appendChild(title);

        if (item.location_name) {
            const loc = document.createElement("p");
            loc.className = "itinerary-location";
            loc.textContent = item.location_name;
            info.appendChild(loc);
        }

        if (item.notes) {
            const note = document.createElement("p");
            note.className = "itinerary-note";
            note.textContent = `Note: ${item.notes}`;
            info.appendChild(note);
        }

        left.append(timeEl, info);

        const actions = document.createElement("div");
        actions.className = "btn-row";

        const editBtn = document.createElement("button");
        editBtn.type = "button";
        editBtn.className = "btn btn-outline btn-sm";
        editBtn.textContent = "Edit";
        editBtn.addEventListener("click", () => openEditItemModal(item));

        const delBtn = document.createElement("button");
        delBtn.type = "button";
        delBtn.className = "btn btn-danger btn-sm";
        delBtn.textContent = "Delete";
        delBtn.addEventListener("click", () => handleDeleteItem(item));

        actions.append(editBtn, delBtn);
        row.append(left, actions);
        return row;
    }

    async function loadWeather(tripId) {
        try {
            const res = await apiRequest(`/api/trips/${tripId}/weather`);
            const data = res.data;
            if (!data || !data.available || !data.daily || data.daily.length === 0) {
                return;
            }
            weatherLocationTitle.textContent = `Weather Forecast — ${data.location}`;
            weatherNote.textContent = data.note || "";
            weatherDaysRow.innerHTML = "";
            data.daily.forEach((d) => {
                const pill = document.createElement("div");
                pill.className = "weather-day-pill";

                const dateEl = document.createElement("div");
                dateEl.style.fontWeight = "700";
                dateEl.textContent = d.date;

                const condEl = document.createElement("div");
                condEl.textContent = `${d.icon || ""} ${d.condition}`;

                const tempEl = document.createElement("div");
                tempEl.className = "muted";
                tempEl.textContent = `${d.temp_min_c ?? "-"}°C – ${d.temp_max_c ?? "-"}°C`;

                pill.append(dateEl, condEl, tempEl);
                weatherDaysRow.appendChild(pill);
            });
            tripWeatherBar.classList.remove("hidden");
        } catch (_) {
            // Non-blocking enhancement
        }
    }

    // -------------------------------------------------------------------------
    // Add Destination Modal (2-Step: Search/Saved Places -> Details)
    // -------------------------------------------------------------------------
    document.getElementById("openAddDestBtn").addEventListener("click", async () => {
        if (!state.currentTrip) return;
        hideAlert(addDestAlert);
        state.selectedDest = null;
        state.externalPlaces = [];
        destSearchInput.value = "";
        destNextBtn.disabled = true;
        externalPlacesSection.classList.add("hidden");
        addDestStep2.classList.add("hidden");
        addDestStep1.classList.remove("hidden");
        openModal(addDestModal);

        await loadSavedPlacesForModal();
    });

    async function loadSavedPlacesForModal() {
        destSavedGrid.innerHTML = "";
        const loadingMsg = document.createElement("p");
        loadingMsg.className = "muted";
        loadingMsg.textContent = "Loading saved places...";
        destSavedGrid.appendChild(loadingMsg);

        try {
            const res = await apiRequest("/api/places");
            state.savedPlaces = Array.isArray(res.data) ? res.data : [];
            renderDestinationGrids();
        } catch (err) {
            destSavedGrid.innerHTML = "";
            showAlert(addDestAlert, err.message, true);
        }
    }

    destSearchForm.addEventListener("submit", async (e) => {
        e.preventDefault();
        hideAlert(addDestAlert);
        const query = destSearchInput.value.trim();
        renderDestinationGrids();

        if (query.length < 2) {
            state.externalPlaces = [];
            externalPlacesSection.classList.add("hidden");
            return;
        }

        externalPlacesSection.classList.remove("hidden");
        destExternalGrid.innerHTML = "";
        const loading = document.createElement("p");
        loading.className = "muted";
        loading.textContent = "Searching external destinations...";
        destExternalGrid.appendChild(loading);

        try {
            const res = await apiRequest(`/api/places/discover?q=${encodeURIComponent(query)}&limit=6`);
            state.externalPlaces = (res.data && res.data.results) ? res.data.results : [];
            renderDestinationGrids();
        } catch (err) {
            destExternalGrid.innerHTML = "";
            showAlert(addDestAlert, err.message, true);
        }
    });

    destSearchInput.addEventListener("input", () => {
        renderDestinationGrids();
    });

    function renderDestinationGrids() {
        const q = destSearchInput.value.trim().toLowerCase();
        const filteredSaved = state.savedPlaces.filter((p) => {
            if (!q) return true;
            const hay = `${p.name || ""} ${p.city || ""} ${p.country_name || ""}`.toLowerCase();
            return hay.includes(q);
        });

        destSavedGrid.innerHTML = "";
        if (filteredSaved.length === 0) {
            const empty = document.createElement("p");
            empty.className = "muted";
            empty.textContent = "No matching saved places.";
            destSavedGrid.appendChild(empty);
        } else {
            filteredSaved.forEach((p, idx) => {
                const loc = [p.city, p.country_name].filter(Boolean).join(", ");
                const option = {
                    key: `saved-${p.id}`,
                    saved_place_id: p.id,
                    activity_title: p.name,
                    location_name: loc,
                    color: coverPalette[idx % coverPalette.length],
                };
                destSavedGrid.appendChild(createDestSelectCard(option));
            });
        }

        if (state.externalPlaces.length > 0) {
            externalPlacesSection.classList.remove("hidden");
            destExternalGrid.innerHTML = "";
            state.externalPlaces.forEach((p, idx) => {
                const loc = [p.city, p.country_name].filter(Boolean).join(", ");
                const option = {
                    key: `ext-${idx}-${p.name}`,
                    saved_place_id: null,
                    activity_title: p.name,
                    location_name: loc || p.address || "",
                    color: coverPalette[(idx + 2) % coverPalette.length],
                };
                destExternalGrid.appendChild(createDestSelectCard(option));
            });
        } else if (q.length >= 2 && externalPlacesSection.classList.contains("hidden") === false && destExternalGrid.children.length === 0) {
            const none = document.createElement("p");
            none.className = "muted";
            none.textContent = "No external destinations found.";
            destExternalGrid.appendChild(none);
        }
    }

    function createDestSelectCard(option) {
        const isSelected = state.selectedDest && state.selectedDest.key === option.key;
        const card = document.createElement("div");
        card.className = "dest-select-card" + (isSelected ? " selected" : "");
        card.addEventListener("click", () => {
            state.selectedDest = isSelected ? null : option;
            destNextBtn.disabled = !state.selectedDest;
            renderDestinationGrids();
        });

        const cover = document.createElement("div");
        cover.className = "dest-select-cover";
        cover.style.backgroundColor = option.color;

        const body = document.createElement("div");
        body.className = "dest-select-body";

        const title = document.createElement("h4");
        title.textContent = option.activity_title;

        const loc = document.createElement("p");
        loc.textContent = option.location_name || "Destination";

        body.append(title, loc);
        card.append(cover, body);
        return card;
    }

    destNextBtn.addEventListener("click", () => {
        if (!state.selectedDest) return;
        hideAlert(addDestAlert);
        step2PreviewName.textContent = state.selectedDest.activity_title;
        step2PreviewLocation.textContent = state.selectedDest.location_name || "";
        document.getElementById("step2PreviewCover").style.backgroundColor = state.selectedDest.color || coverPalette[0];

        const defaultDate = (state.activeDay && state.activeDay !== "unscheduled") ? state.activeDay : "";
        populateDateSelect(addItemDate, defaultDate);
        addItemTime.value = "";
        addItemNote.value = "";

        addDestStep1.classList.add("hidden");
        addDestStep2.classList.remove("hidden");
    });

    destBackBtn.addEventListener("click", () => {
        hideAlert(addDestAlert);
        addDestStep2.classList.add("hidden");
        addDestStep1.classList.remove("hidden");
    });

    addDestStep2.addEventListener("submit", async (e) => {
        e.preventDefault();
        if (!state.currentTrip || !state.selectedDest) return;
        hideAlert(addDestAlert);

        const saveBtn = document.getElementById("destSaveBtn");
        saveBtn.disabled = true;

        try {
            const payload = {
                saved_place_id: state.selectedDest.saved_place_id,
                activity_title: state.selectedDest.activity_title,
                location_name: state.selectedDest.location_name,
                day_date: addItemDate.value || null,
                start_time: addItemTime.value || null,
                notes: addItemNote.value.trim() || null,
            };

            await apiRequest(`/api/trips/${state.currentTrip.id}/itinerary`, "POST", payload);
            closeModal(addDestModal);
            showAlert(globalAlert, "Destination added to itinerary.");
            state.activeDay = payload.day_date ? payload.day_date : "unscheduled";
            await openTripOverview(state.currentTrip.id, false);
        } catch (err) {
            showAlert(addDestAlert, err.message, true);
        } finally {
            saveBtn.disabled = false;
        }
    });

    // -------------------------------------------------------------------------
    // Edit / Delete Itinerary Item
    // -------------------------------------------------------------------------
    function openEditItemModal(item) {
        hideAlert(editItemAlert);
        editItemId.value = String(item.id);
        editPreviewName.textContent = item.activity_title;
        editPreviewLocation.textContent = item.location_name || "";
        populateDateSelect(editItemDate, item.day_date || "");
        editItemTime.value = formatTimeInput(item.start_time);
        editItemNote.value = item.notes || "";
        openModal(editItemModal);
    }

    editItemForm.addEventListener("submit", async (e) => {
        e.preventDefault();
        if (!state.currentTrip) return;
        hideAlert(editItemAlert);

        const itemId = editItemId.value;
        const saveBtn = document.getElementById("editItemSaveBtn");
        saveBtn.disabled = true;

        try {
            const payload = {
                day_date: editItemDate.value || null,
                start_time: editItemTime.value || null,
                notes: editItemNote.value.trim() || null,
            };

            await apiRequest(`/api/trips/${state.currentTrip.id}/itinerary/${itemId}`, "PUT", payload);
            closeModal(editItemModal);
            showAlert(globalAlert, "Itinerary item updated.");
            state.activeDay = payload.day_date ? payload.day_date : "unscheduled";
            await openTripOverview(state.currentTrip.id, false);
        } catch (err) {
            showAlert(editItemAlert, err.message, true);
        } finally {
            saveBtn.disabled = false;
        }
    });

    async function handleDeleteItem(item) {
        if (!state.currentTrip) return;
        if (!window.confirm(`Remove "${item.activity_title}" from this itinerary?`)) {
            return;
        }
        try {
            await apiRequest(`/api/trips/${state.currentTrip.id}/itinerary/${item.id}`, "DELETE", {});
            showAlert(globalAlert, "Itinerary item removed.");
            await openTripOverview(state.currentTrip.id, false);
        } catch (err) {
            showAlert(globalAlert, err.message, true);
        }
    }

    // -------------------------------------------------------------------------
    // Initial Load
    // -------------------------------------------------------------------------
    const initialTripId = metaEl.dataset.initialTripId ? Number(metaEl.dataset.initialTripId) : null;
    if (initialTripId) {
        openTripOverview(initialTripId, false);
    } else {
        loadTrips();
    }
});

</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
