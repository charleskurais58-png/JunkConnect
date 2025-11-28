<?php
// pages/homeowners/waste_listing.php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
require_once __DIR__ . '/../../includes/auth.php';
if (empty($_SESSION['user'])) {
    $base = compute_base_url();
    header("Location: {$base}/index.php?action=login");
    exit;
}
include __DIR__ . '/../../includes/header.php';
?>

<div>
  <h2><i class="fa-solid fa-plus-circle"></i> Add Waste Items</h2>
  <div class="small">List your recyclable materials for sale</div>

  <form id="postForm" style="margin-top:16px; max-width:600px;">
    <div class="card">
      <h3 style="margin-top:0;">Item Details</h3>
      
      <label>Title *</label>
      <input name="title" placeholder="e.g., Clear PET bottles - 10kg" required />
      
      <label>Material Type *</label>
      <select name="material" required>
        <option value="">Select material...</option>
        <option value="Plastic (PET)">Plastic (PET)</option>
        <option value="Plastic (HDPE)">Plastic (HDPE)</option>
        <option value="Aluminum">Aluminum</option>
        <option value="Glass">Glass</option>
        <option value="Paper">Paper</option>
        <option value="Cardboard">Cardboard</option>
        <option value="Electronics">Electronics</option>
        <option value="Metal">Metal</option>
        <option value="Furniture">Furniture</option>
        <option value="Misc">Misc</option>
      </select>
      
      <div style="display:grid; grid-template-columns:1fr 100px; gap:12px;">
        <div>
          <label>Quantity *</label>
          <input name="qty" type="number" step="0.01" min="0.01" placeholder="0" required />
        </div>
        <div>
          <label>Unit</label>
          <select name="unit">
            <option value="kg">kg</option>
            <option value="g">g</option>
            <option value="pieces">pieces</option>
            <option value="bags">bags</option>
            <option value="boxes">boxes</option>
          </select>
        </div>
      </div>
      
      <label>Price per Unit (₱) *</label>
      <input name="price" type="number" step="0.01" min="0" placeholder="0.00" required />
      
      <label>Condition</label>
      <input name="condition_label" placeholder="e.g., clean, mixed, damaged, excellent" />
      
      <label>Description (optional)</label>
      <textarea name="description" rows="3" placeholder="Additional details about the item..."></textarea>
    </div>

    <div class="card" style="margin-top:16px;">
      <h3 style="margin-top:0;">Photos</h3>
      <div class="small" style="margin-bottom:8px;">Upload photos to attract buyers (max 5 images)</div>
      <input type="file" id="imageUpload" accept="image/*" multiple style="margin-bottom:12px;" />
      <div id="imagePreview" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(100px, 1fr)); gap:8px; margin-top:12px;"></div>
    </div>

    <div class="card" style="margin-top:16px;">
      <h3 style="margin-top:0;">Location (Optional)</h3>
      <div class="small" style="margin-bottom:8px;">Help buyers find you by adding your location</div>
      <button type="button" id="btnGetLocation" class="btn alt">
        <i class="fa-solid fa-map-marker-alt"></i> Use Current Location
      </button>
      <input type="hidden" name="lat" id="latField" />
      <input type="hidden" name="lng" id="lngField" />
      <div id="locationStatus" class="small" style="margin-top:8px;"></div>
    </div>

    <input type="hidden" name="csrf" id="csrfField" />
    
    <div style="margin-top:16px; display:flex; gap:8px;">
      <button class="btn" type="submit" style="flex:1;">
        <i class="fa-solid fa-check"></i> Post Item
      </button>
      <a href="<?php echo $base; ?>/pages/homeowners/dashboard.php" class="btn alt" style="flex:1; text-align:center;">
        Cancel
      </a>
    </div>
  </form>
</div>

<script>
(function(){
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const form = document.getElementById('postForm');
  const csrfField = document.getElementById('csrfField');
  const imageUpload = document.getElementById('imageUpload');
  const imagePreview = document.getElementById('imagePreview');
  let selectedImages = [];

  csrfField.value = csrf;

  // Image preview
  imageUpload.addEventListener('change', (e) => {
    const files = Array.from(e.target.files).slice(0, 5);
    selectedImages = files;
    imagePreview.innerHTML = '';

    files.forEach((file, index) => {
      const reader = new FileReader();
      reader.onload = (e) => {
        const div = document.createElement('div');
        div.style.position = 'relative';
        div.innerHTML = `
          <img src="${e.target.result}" style="width:100%; height:100px; object-fit:cover; border-radius:4px; border:1px solid #ddd;" />
          <button type="button" onclick="removeImage(${index})" style="position:absolute; top:4px; right:4px; background:red; color:white; border:none; border-radius:50%; width:24px; height:24px; cursor:pointer;">×</button>
        `;
        imagePreview.appendChild(div);
      };
      reader.readAsDataURL(file);
    });
  });

  window.removeImage = function(index) {
    selectedImages.splice(index, 1);
    const dt = new DataTransfer();
    selectedImages.forEach(file => dt.items.add(file));
    imageUpload.files = dt.files;
    imageUpload.dispatchEvent(new Event('change'));
  };

  // Get location
  document.getElementById('btnGetLocation').addEventListener('click', () => {
    if (navigator.geolocation) {
      document.getElementById('locationStatus').innerText = 'Getting location...';
      navigator.geolocation.getCurrentPosition(
        (position) => {
          document.getElementById('latField').value = position.coords.latitude;
          document.getElementById('lngField').value = position.coords.longitude;
          document.getElementById('locationStatus').innerHTML = `
            <span style="color:green;">✓ Location set</span><br>
            <small>Lat: ${position.coords.latitude.toFixed(6)}, Lng: ${position.coords.longitude.toFixed(6)}</small>
          `;
        },
        (error) => {
          document.getElementById('locationStatus').innerHTML = '<span style="color:red;">Failed to get location</span>';
        }
      );
    } else {
      document.getElementById('locationStatus').innerHTML = '<span style="color:red;">Geolocation not supported</span>';
    }
  });

  // Form submission
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());

    // Upload images first if any
    const imageIds = [];
    if (selectedImages.length > 0) {
      for (const image of selectedImages) {
        const imgFormData = new FormData();
        imgFormData.append('image', image);
        imgFormData.append('csrf', csrf);

        try {
          const imgRes = await fetch('../../api/image_upload.php', {
            method: 'POST',
            body: imgFormData
          });
          const imgResult = await imgRes.json();
          if (imgResult.ok && imgResult.image_path) {
            imageIds.push(imgResult.image_path);
          }
        } catch(err) {
          console.error('Image upload error:', err);
        }
      }
    }

    // Create post
    try {
      const res = await fetch('../../api/posts_create.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });

      const result = await res.json();
      if (result.ok) {
        // Link images to post
        if (imageIds.length > 0 && result.id) {
          for (const imagePath of imageIds) {
            await fetch('../../api/image_link_to_post.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({
                post_id: result.id,
                image_path: imagePath,
                csrf: csrf
              })
            });
          }
        }

        alert('Item posted successfully!');
        window.location.href = '<?php echo $base; ?>/pages/homeowners/dashboard.php';
      } else {
        alert(result.error || 'Failed to post item');
      }
    } catch(err) {
      console.error(err);
      alert('Failed to post item');
    }
  });
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
