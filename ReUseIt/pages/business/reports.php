<?php
// pages/business/reports.php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/role_check.php';
require_role(['business']);
$userId = current_user_id();
include __DIR__ . '/../../includes/header.php';

// Get analytics data
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(t.created_at, '%Y-%m') as month,
        SUM(t.amount) as total_earnings,
        SUM(p.qty) as total_waste
    FROM transactions t
    LEFT JOIN posts p ON p.id = t.item_id
    WHERE t.seller_id = :user_id AND t.status = 'completed'
    GROUP BY month
    ORDER BY month DESC
    LIMIT 12
");
$stmt->execute(['user_id' => $userId]);
$monthlyData = $stmt->fetchAll();
?>

<div>
  <h2><i class="fa-solid fa-chart-bar"></i> Business Reports & Analytics</h2>
  <div class="small">Track your waste reduction and earnings over time</div>

  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(250px, 1fr)); gap:16px; margin-top:16px;">
    <div class="card stat">
      <div class="small">Total Waste Reduced</div>
      <div style="font-weight:700; font-size:1.5em;">
        <?php 
        $totalWaste = array_sum(array_column($monthlyData, 'total_waste'));
        echo number_format($totalWaste, 2); 
        ?> kg
      </div>
    </div>
    <div class="card stat">
      <div class="small">Total Earnings</div>
      <div style="font-weight:700; font-size:1.5em;">
        ₱<?php 
        $totalEarnings = array_sum(array_column($monthlyData, 'total_earnings'));
        echo number_format($totalEarnings, 2); 
        ?>
      </div>
    </div>
    <div class="card stat">
      <div class="small">Completed Transactions</div>
      <div style="font-weight:700; font-size:1.5em;">
        <?php echo count($monthlyData); ?>
      </div>
    </div>
  </div>

  <div class="card" style="margin-top:16px;">
    <h3 style="margin-top:0;">Monthly Trends</h3>
    <canvas id="trendsChart" style="max-height:400px;"></canvas>
  </div>
</div>

<script>
(function(){
  if (typeof Chart !== 'undefined') {
    const ctx = document.getElementById('trendsChart');
    const monthlyData = <?php echo json_encode($monthlyData); ?>;
    
    new Chart(ctx, {
      type: 'line',
      data: {
        labels: monthlyData.map(d => d.month).reverse(),
        datasets: [{
          label: 'Waste Reduced (kg)',
          data: monthlyData.map(d => parseFloat(d.total_waste || 0)).reverse(),
          borderColor: '#2f7a3a',
          backgroundColor: 'rgba(47, 122, 58, 0.1)',
          yAxisID: 'y',
        }, {
          label: 'Earnings (₱)',
          data: monthlyData.map(d => parseFloat(d.total_earnings || 0)).reverse(),
          borderColor: '#d4a832',
          backgroundColor: 'rgba(212, 168, 50, 0.1)',
          yAxisID: 'y1',
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: { type: 'linear', position: 'left' },
          y1: { type: 'linear', position: 'right', grid: { drawOnChartArea: false } }
        }
      }
    });
  }
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

