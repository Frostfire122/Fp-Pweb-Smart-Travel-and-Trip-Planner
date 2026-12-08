<?php
/** @var array $currentUser */
$pageTitle = 'Flight / Place Discovery & Reviews — Smart Travel';
require __DIR__ . '/../layouts/header.php';
?>
<div id="currentUserMeta"
     data-user-id="<?= (int) $currentUser['id'] ?>"
     data-user-role="<?= Validator::escapeHtml($currentUser['role']) ?>"></div>

<section class="page-header">
    <div>
        <h1>Flight / Place Discovery &amp; Reviews</h1>
        <p class="muted">Search global airports, landmarks, and cities via live External APIs (Nominatim / Geoapify &amp; REST Countries), save destinations, and share verified traveler reviews.</p>
    </div>
</section>

<div id="globalAlert" class="alert hidden"></div>

<!-- 1. External API Discovery Panel -->
<section class="card">
    <h2>1. Discover Destinations &amp; Airports (External API)</h2>
    <form id="discoverForm" class="search-bar">
        <input type="text" id="discoverQuery" required minlength="2" maxlength="120"
               placeholder="Try 'Narita Airport', 'Bali', 'Eiffel Tower', or 'Kyoto'...">
        <button type="submit" class="btn btn-primary" id="discoverBtn">Search External API</button>
    </form>
    <div id="discoverResults" class="grid-cards"></div>
</section>

<!-- 2. Saved Places (Relational CRUD) & Reviews Split Layout -->
<div class="two-col">
    <section class="card">
        <div class="section-title-row">
            <h2>2. Saved Places</h2>
            <label class="checkbox-inline">
                <input type="checkbox" id="filterMineOnly"> Show only mine
            </label>
        </div>
        <div id="savedPlacesList" class="stack-list">
            <p class="muted">Loading saved places...</p>
        </div>
    </section>

    <section class="card">
        <div id="placeDetailEmpty">
            <h2>3. Place Details &amp; Traveler Reviews</h2>
            <p class="muted">Select a saved place on the left to inspect coordinates, edit notes, or read and write reviews.</p>
        </div>

        <div id="placeDetailPanel" class="hidden">
            <div class="detail-header">
                <div>
                    <span id="detailCategory" class="badge"></span>
                    <h2 id="detailName"></h2>
                    <p id="detailLocation" class="muted"></p>
                </div>
                <div id="detailOwnerActions" class="btn-row hidden">
                    <button type="button" id="editPlaceBtn" class="btn btn-outline btn-sm">Edit Notes</button>
                    <button type="button" id="deletePlaceBtn" class="btn btn-danger btn-sm">Delete</button>
                </div>
            </div>

            <div class="meta-box">
                <div><strong>Coordinates:</strong> <span id="detailCoords"></span></div>
                <div><strong>Currency:</strong> <span id="detailCurrency"></span></div>
                <div><strong>Rating:</strong> <span id="detailRating"></span></div>
                <div><strong>Travel Notes:</strong> <p id="detailNotes" class="notes-text"></p></div>
            </div>

            <!-- Edit Saved Place Inline Form -->
            <form id="editPlaceForm" class="subform hidden">
                <h3>Edit Saved Place</h3>
                <div class="form-group">
                    <label for="editPlaceName">Place Name</label>
                    <input type="text" id="editPlaceName" required minlength="2" maxlength="150">
                </div>
                <div class="form-group">
                    <label for="editPlaceCategory">Category</label>
                    <input type="text" id="editPlaceCategory" required maxlength="80">
                </div>
                <div class="form-group">
                    <label for="editPlaceNotes">Travel Notes</label>
                    <textarea id="editPlaceNotes" rows="3" maxlength="1000"></textarea>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                    <button type="button" id="cancelEditPlaceBtn" class="btn btn-outline btn-sm">Cancel</button>
                </div>
            </form>

            <hr class="divider">

            <!-- Submit / Edit Review Form -->
            <form id="reviewForm" class="subform">
                <h3 id="reviewFormTitle">Write a Review</h3>
                <input type="hidden" id="editingReviewId" value="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="reviewRating">Rating (1–5)</label>
                        <select id="reviewRating" required>
                            <option value="5">5 - Excellent</option>
                            <option value="4">4 - Very Good</option>
                            <option value="3">3 - Average</option>
                            <option value="2">2 - Poor</option>
                            <option value="1">1 - Terrible</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="reviewVisitDate">Visit Date (Optional)</label>
                        <input type="date" id="reviewVisitDate">
                    </div>
                </div>
                <div class="form-group">
                    <label for="reviewTitle">Review Title</label>
                    <input type="text" id="reviewTitle" required minlength="3" maxlength="120" placeholder="Great airport transit & lounges">
                </div>
                <div class="form-group">
                    <label for="reviewComment">Your Experience</label>
                    <textarea id="reviewComment" rows="3" required minlength="5" maxlength="2000" placeholder="Share tips, best time to visit, or transport advice..."></textarea>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary" id="submitReviewBtn">Submit Review</button>
                    <button type="button" id="cancelReviewEditBtn" class="btn btn-outline hidden">Cancel Edit</button>
                </div>
            </form>

            <h3>Reviews</h3>
            <div id="reviewsList" class="stack-list"></div>
        </div>
    </section>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
