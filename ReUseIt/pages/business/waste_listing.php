<?php
// pages/business/waste_listing.php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/role_check.php';
require_role(['business']);
$userId = current_user_id();
include __DIR__ . '/../../includes/header.php';
?>

<div>
  <h2><i class="fa-solid fa-boxes"></i> Add Bulk Waste Items</h2>
  <div class="small">List your bulk recyclable materials for businesses</div>

  <form id="postForm" style="margin-top:16px; max-width:600px;">
    <div class="card">
      <h3 style="margin-top:0;">Bulk Item Details</h3>
      
      <label>Title *</label>
      <input name="title" placeholder="e.g., Cardboard boxes - 50kg" required />
      
      <label>Material Type *</label>
      <select name="material" required>
        <option value="">Select material...</option>
        <option value="Cardboard">Cardboard</option>
        <option value="Plastic Bottles">Plastic Bottles</option>
        <option value="Food Packaging">Food Packaging</option>
        <option value="Aluminum Cans">Aluminum Cans</option>
        <option value="Glass">Glass</option>
        <option value="Paper">Paper</option>
        <option value="Electronics">Electronics</option>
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
            <option value="boxes">boxes</option>
            <option value="bags">bags</option>
            <option value="pieces">pieces</option>
          </select>
        </div>
      </div>
      
      <label>Price per Unit (₱) *</label>
      <input name="price" type="number" step="0.01" min="0" placeholder="0.00" required />
      
      <label>Condition</label>
      <input name="condition_label" placeholder="e.g., clean, mixed, sorted" />
      
      <label>Description (optional)</label>
      <textarea name="description" rows="3" placeholder="Additional details..."></textarea>
    </div>

    <div class="card" style="margin-top:16px;">
      <h3 style="margin-top:0;">Photos</h3>
      <input type="file" id="imageUpload" accept="image/*" multiple style="margin-bottom:12px;" />
      <div id="imagePreview" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(100px, 1fr)); gap:8px; margin-top:12px;"></div>
    </div>

    <input type="hidden" name="lat" id="latField" />
    <input type="hidden" name="lng" id="lngField" />
    <input type="hidden" name="csrf" id="csrfField" />
    
    <div style="margin-top:16px; display:flex; gap:8px;">
      <button class="btn" type="submit" style="flex:1;"><i class="fa-solid fa-check"></i> Post Bulk Item</button>
      <a href="<?php echo $base; ?>/pages/business/dashboard.php" class="btn alt" style="flex:1; text-align:center;">Cancel</a>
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

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());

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

    try {
      const res = await fetch('../../api/posts_create.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });

      const result = await res.json();
      if (result.ok) {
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
        alert('Bulk item posted successfully!');
        window.location.href = '<?php echo $base; ?>/pages/business/dashboard.php';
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

