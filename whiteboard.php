<?php
require_once 'config.php';
require_once 'auth.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// جلب بيانات الجلسة إذا كانت موجودة
$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;
$session_data = null;

if ($session_id) {
    $stmt = $pdo->prepare("SELECT whiteboard_data FROM sessions WHERE id = ?");
    $stmt->execute([$session_id]);
    $session_data = $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة الرسم التفاعلية</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        #whiteboard-container {
            display: flex;
            height: 80vh;
            border: 1px solid #ddd;
            background: white;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        #tools {
            width: 100px;
            background: #f0f0f0;
            padding: 10px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .tool-btn {
            padding: 10px;
            border: 1px solid #ccc;
            background: white;
            cursor: pointer;
            text-align: center;
            border-radius: 4px;
        }
        .tool-btn.active {
            background: #4CAF50;
            color: white;
            border-color: #4CAF50;
        }
        #whiteboard {
            flex: 1;
            cursor: crosshair;
            touch-action: none;
        }
        #participants {
            width: 200px;
            background: #f0f0f0;
            padding: 10px;
            overflow-y: auto;
        }
        .controls {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        button {
            padding: 10px 15px;
            background: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container py-4">
        <div class="controls">
            <button id="clearBtn" class="btn btn-danger">
                <i class="bi bi-trash"></i> مسح اللوحة
            </button>
            <button id="saveBtn" class="btn btn-primary">
                <i class="bi bi-save"></i> حفظ الرسم
            </button>
        </div>
        
        <div id="whiteboard-container">
            <div id="tools">
                <div class="tool-btn active" data-tool="pen">
                    <i class="bi bi-pencil"></i> قلم
                </div>
                <div class="tool-btn" data-tool="eraser">
                    <i class="bi bi-eraser"></i> ممحاة
                </div>
                <div class="tool-btn" data-tool="text">
                    <i class="bi bi-fonts"></i> نص
                </div>
                <div class="tool-btn" data-tool="rectangle">
                    <i class="bi bi-square"></i> مربع
                </div>
                <div class="tool-btn" data-tool="circle">
                    <i class="bi bi-circle"></i> دائرة
                </div>
                <div>
                    <label>لون:</label>
                    <input type="color" id="colorPicker" value="#000000">
                </div>
                <div>
                    <label>سمك الخط:</label>
                    <input type="range" id="lineWidth" min="1" max="20" value="5">
                </div>
            </div>
            
            <canvas id="whiteboard"></canvas>
            
            <div id="participants">
                <h5>المشاركون</h5>
                <div id="users-list">
                    <div class="user"><?php echo $_SESSION['username']; ?></div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/socket.io-client@4.5.4/dist/socket.io.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // العناصر الأساسية
            const canvas = document.getElementById('whiteboard');
            const ctx = canvas.getContext('2d');
            const toolButtons = document.querySelectorAll('.tool-btn');
            const colorPicker = document.getElementById('colorPicker');
            const lineWidth = document.getElementById('lineWidth');
            const clearBtn = document.getElementById('clearBtn');
            const saveBtn = document.getElementById('saveBtn');
            
            // حالة الرسم
            let isDrawing = false;
            let currentTool = 'pen';
            let currentColor = '#000000';
            let currentLineWidth = 5;
            let lastX = 0;
            let lastY = 0;
            let startX, startY;
            
            // WebSocket Connection
            const socket = io('http://localhost:3000');
            const roomId = <?php echo $session_id ? $session_id : "'general'"; ?>;
            
            // ضبط حجم Canvas
            function resizeCanvas() {
                const container = document.getElementById('whiteboard-container');
                canvas.width = container.clientWidth - 300;
                canvas.height = container.clientHeight;
            }
            
            // اختيار الأداة
            toolButtons.forEach(btn => {
                btn.addEventListener('click', function() {
                    toolButtons.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    currentTool = this.dataset.tool;
                });
            });
            
            // تغيير اللون
            colorPicker.addEventListener('input', function() {
                currentColor = this.value;
            });
            
            // تغيير عرض الخط
            lineWidth.addEventListener('input', function() {
                currentLineWidth = this.value;
            });
            
            // أحداث الرسم
            canvas.addEventListener('mousedown', startDrawing);
            canvas.addEventListener('mousemove', draw);
            canvas.addEventListener('mouseup', stopDrawing);
            canvas.addEventListener('mouseout', stopDrawing);
            
            function startDrawing(e) {
                isDrawing = true;
                [lastX, lastY] = [e.offsetX, e.offsetY];
                [startX, startY] = [e.offsetX, e.offsetY];
                
                if (currentTool === 'text') {
                    const text = prompt('أدخل النص:');
                    if (text) {
                        ctx.font = `${currentLineWidth * 5}px Arial`;
                        ctx.fillStyle = currentColor;
                        ctx.fillText(text, lastX, lastY);
                    }
                    isDrawing = false;
                }
            }
            
            function draw(e) {
                if (!isDrawing) return;
                
                ctx.lineJoin = 'round';
                ctx.lineCap = 'round';
                
                switch(currentTool) {
                    case 'pen':
                        ctx.globalCompositeOperation = 'source-over';
                        ctx.strokeStyle = currentColor;
                        ctx.lineWidth = currentLineWidth;
                        ctx.lineTo(e.offsetX, e.offsetY);
                        ctx.stroke();
                        break;
                        
                    case 'eraser':
                        ctx.globalCompositeOperation = 'destination-out';
                        ctx.lineWidth = currentLineWidth * 2;
                        ctx.lineTo(e.offsetX, e.offsetY);
                        ctx.stroke();
                        break;
                }
                
                [lastX, lastY] = [e.offsetX, e.offsetY];
            }
            
            function stopDrawing() {
                isDrawing = false;
                ctx.beginPath();
            }
            
            // مسح اللوحة
            clearBtn.addEventListener('click', function() {
                if (confirm('هل تريد مسح اللوحة بالكامل؟')) {
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                }
            });
            
            // حفظ الرسم
            saveBtn.addEventListener('click', function() {
                const dataUrl = canvas.toDataURL('image/png');
                const link = document.createElement('a');
                link.download = 'whiteboard-' + new Date().toISOString() + '.png';
                link.href = dataUrl;
                link.click();
            });
            
            // التهيئة الأولية
            window.addEventListener('resize', resizeCanvas);
            resizeCanvas();
            
            // WebSocket Events
            socket.on('connect', () => {
                console.log('Connected to whiteboard server');
                socket.emit('join-room', roomId);
            });
        });
    </script>
</body>
</html>