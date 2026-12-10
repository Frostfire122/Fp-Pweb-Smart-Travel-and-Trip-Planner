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

<script src="/js/itinerary.js" defer></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
