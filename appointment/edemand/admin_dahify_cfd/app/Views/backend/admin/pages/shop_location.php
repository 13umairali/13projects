<?php
$e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$cities = ['Islamabad','Rawalpindi','Lahore','Karachi','Faisalabad','Multan','Peshawar','Quetta','Hyderabad','Sialkot','Gujranwala','Gujrat','Bahawalpur','Sargodha','Sukkur','Larkana','Sahiwal','Rahim Yar Khan','Abbottabad','Mardan','Mirpur','Muzaffarabad','Gilgit','Jhelum','Attock','Wah Cantt','Taxila','Murree','Chakwal','Sheikhupura','Kasur','Okara','Dera Ghazi Khan','Mingora','Nawabshah'];
?>
<div class="main-content">
    <section class="section" id="pill-shop_location" role="tabpanel">
        <div class="section-header mt-2">
            <h1>Shop Location</h1>
            <div class="section-header-breadcrumb">
                <div class="breadcrumb-item active"><a href="<?= base_url('/admin/dashboard') ?>"><i class="fas fa-home-alt text-primary"></i> Dashboard</a></div>
                <div class="breadcrumb-item"><a href="<?= base_url('/admin/settings/system-settings') ?>">System Settings</a></div>
                <div class="breadcrumb-item">Shop Location</div>
            </div>
        </div>

        <?= form_open_multipart(base_url('admin/settings/shop-location')) ?>
        <div class="row">
            <div class="col-lg-7">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">

                        <div class="custom-control custom-switch mb-4">
                            <input type="checkbox" class="custom-control-input" id="enabled" name="enabled" <?= !empty($shop['enabled']) ? 'checked' : '' ?>>
                            <label class="custom-control-label font-weight-bold" for="enabled">Show shop location on the website</label>
                        </div>

                        <div class="form-group">
                            <label for="name">Shop name</label>
                            <input type="text" class="form-control" id="name" name="name" maxlength="120" value="<?= $e($shop['name']) ?>" placeholder="e.g. Dahify Beauty Studio">
                        </div>

                        <div class="form-group">
                            <label for="city">City <small class="text-muted">(pick from the list or type your own)</small></label>
                            <input type="text" class="form-control" id="city" name="city" maxlength="80" list="city_list" autocomplete="off" value="<?= $e($shop['city']) ?>" placeholder="e.g. Islamabad">
                            <datalist id="city_list">
                                <?php foreach ($cities as $c) : ?><option value="<?= $e($c) ?>"><?php endforeach; ?>
                            </datalist>
                        </div>

                        <div class="form-group">
                            <label for="address">Full address</label>
                            <input type="text" class="form-control" id="address" name="address" maxlength="250" value="<?= $e($shop['address']) ?>" placeholder="Shop 5, Blue Area">
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone (optional)</label>
                            <input type="text" class="form-control" id="phone" name="phone" maxlength="40" value="<?= $e($shop['phone']) ?>" placeholder="+92 300 1234567">
                        </div>

                        <div class="form-group">
                            <label for="maps_url">Google Maps link</label>
                            <input type="url" class="form-control" id="maps_url" name="maps_url" value="<?= $e($shop['maps_url']) ?>" placeholder="https://maps.app.goo.gl/...  or  https://www.google.com/maps/place/...">
                            <small class="text-muted">Google Maps &rarr; find your shop &rarr; Share &rarr; Copy link, then paste it here. Visitors get a "Get Directions" button that opens this link.</small>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="lat">Latitude <small class="text-muted">(optional)</small></label>
                                <input type="text" class="form-control" id="lat" name="lat" value="<?= $e($shop['lat']) ?>" placeholder="33.684422">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="lng">Longitude <small class="text-muted">(optional)</small></label>
                                <input type="text" class="form-control" id="lng" name="lng" value="<?= $e($shop['lng']) ?>" placeholder="73.047885">
                            </div>
                        </div>
                        <small class="text-muted d-block mb-4">Leave both empty and they are filled automatically from your link when you save. To type them yourself: right-click your shop on Google Maps and click the numbers to copy.</small>

                        <div class="custom-control custom-switch mb-2">
                            <input type="checkbox" class="custom-control-input" id="use_default" name="use_default" <?= !empty($shop['use_default']) ? 'checked' : '' ?>>
                            <label class="custom-control-label font-weight-bold" for="use_default">Use this as the website's default location</label>
                        </div>
                        <small class="text-muted d-block mb-4">Recommended for a single shop. Visitors are treated as being at your shop, so no Google location search is needed. This turns on "Disable Landing Page Settings" and fills its Default Latitude/Longitude (this hides the landing page rating, FAQ, category and process-flow sections, as that setting does). Your provider must be inside the Max serviceable distance.</small>

                        <button type="submit" class="btn btn-primary px-4">Save</button>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h5 class="font-weight-bold mb-3">Preview</h5>
                        <?php if (!empty($shop_embed)) : ?>
                            <iframe src="<?= $e($shop_embed) ?>" style="width:100%;height:300px;border:0;border-radius:10px;" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Shop location"></iframe>
                            <p class="text-muted mt-3 mb-0">
                                <?php if ($shop['lat'] !== '') : ?>
                                    Using coordinates <strong><?= $e($shop['lat']) ?>, <?= $e($shop['lng']) ?></strong>.
                                <?php else : ?>
                                    Using the address and city text. Add a link or coordinates for an exact pin.
                                <?php endif; ?>
                            </p>
                        <?php else : ?>
                            <p class="text-muted mb-0">Nothing to preview yet. Save a city, an address, or a Google Maps link.</p>
                        <?php endif; ?>
                        <hr>
                        <h6 class="font-weight-bold">How the map position is chosen</h6>
                        <ol class="text-muted pl-3 mb-0">
                            <li>Latitude + Longitude you typed</li>
                            <li>Coordinates found in your Google Maps link</li>
                            <li>Address + city text</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        <?= form_close() ?>
    </section>
</div>
