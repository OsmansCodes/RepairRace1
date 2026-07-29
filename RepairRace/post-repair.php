<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_login(['customer']);
$db = new Database();
$deviceTypes = $db->fetchAll("SELECT name FROM device_types ORDER BY name");
$pageTitle = 'Post a repair · RepairRace';
$activeNav = 'post-repair';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.5rem;">
    <div class="container-narrow">
        <div class="page-head">
            <div>
                <h2>Post a repair request</h2>
                <p>Verified technicians for this device will see your job right away.</p>
            </div>
        </div>

        <form action="process_post_repair.php" method="POST" enctype="multipart/form-data" class="card">
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">Device type</label>
                    <select class="form-control" name="device_type" required>
                        <?php foreach ($deviceTypes as $d): ?>
                            <option value="<?= e($d['name']) ?>"><?= e($d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Describe the problem</label>
                    <textarea class="form-control" name="issue_description" rows="4" required placeholder="What's happening, when it started, anything a technician should know."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Photos</label>
                    <div class="dropzone" data-preview="#photo-preview">
                        <input type="file" name="photos[]" accept="image/*" multiple>
                        <i class="fas fa-camera"></i> Click to add photos
                    </div>
                    <div id="photo-preview" class="preview-grid"></div>
                </div>

                <div class="form-group">
                    <label class="form-label">Video (optional)</label>
                    <div class="dropzone" data-preview="#video-preview">
                        <input type="file" name="video" accept="video/*">
                        <i class="fas fa-video"></i> Click to add a short video
                    </div>
                    <div id="video-preview" class="preview-grid"></div>
                </div>

                <div class="form-group">
                    <label class="form-label">Your location</label>
                    <div class="map-row">
                        <button type="button" class="btn btn-outline btn-sm" id="useMyLocation"><i class="fas fa-location-crosshairs"></i> Use my current location</button>
                        <span class="map-coords" id="coordsLabel">Drag the pin or click the map to set your location</span>
                    </div>
                    <div class="map-box" id="locationMap"></div>
                    <input type="hidden" name="latitude" id="latitude" value="23.8103">
                    <input type="hidden" name="longitude" id="longitude" value="90.4125">
                </div>

                <div class="form-group">
                    <label class="form-label">Address (optional)</label>
                    <input class="form-control" type="text" name="address" placeholder="House/road, area, city">
                </div>

                <div class="form-group">
                    <label class="form-label">Urgency</label>
                    <div class="radio-group">
                        <label class="radio-card"><input type="radio" name="urgency" value="Low"><i class="fas fa-clock"></i><br>Low</label>
                        <label class="radio-card checked"><input type="radio" name="urgency" value="Medium" checked><i class="fas fa-exclamation"></i><br>Medium</label>
                        <label class="radio-card"><input type="radio" name="urgency" value="High"><i class="fas fa-triangle-exclamation"></i><br>High</label>
                    </div>
                </div>

                <button class="btn btn-primary btn-lg btn-block" type="submit"><i class="fas fa-paper-plane"></i> Post request</button>
            </div>
        </form>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var latInput = document.getElementById('latitude');
    var lngInput = document.getElementById('longitude');
    var coordsLabel = document.getElementById('coordsLabel');

    var picker = RepairRaceMap.initPicker('locationMap', {
        lat: parseFloat(latInput.value),
        lng: parseFloat(lngInput.value),
        onChange: function (lat, lng) {
            latInput.value = lat.toFixed(7);
            lngInput.value = lng.toFixed(7);
            coordsLabel.textContent = lat.toFixed(5) + ', ' + lng.toFixed(5);
        }
    });

    document.getElementById('useMyLocation').addEventListener('click', function () {
        picker.useMyLocation();
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
