// Track tab switches
let tabSwitches = 0;
document.addEventListener('visibilitychange', function() {
    if (document.hidden) {
        tabSwitches++;
        logCheatingAttempt('tab_switch', `User switched tabs/windows ${tabSwitches} times`);
        
        if (tabSwitches > 3) {
            warnUser();
        }
    }
});

// Track mouse movements for unusual patterns
let mouseMovements = [];
document.addEventListener('mousemove', function(e) {
    mouseMovements.push({
        x: e.clientX,
        y: e.clientY,
        time: Date.now()
    });
    
    // Keep only last 20 movements
    if (mouseMovements.length > 20) {
        mouseMovements.shift();
    }
    
    // Analyze for patterns (simple example)
    if (mouseMovements.length >= 20) {
        const avgSpeed = calculateMouseSpeed(mouseMovements);
        if (avgSpeed > 500) { // Arbitrary threshold
            logCheatingAttempt('unusual_mouse', `Unusually fast mouse movements detected`);
        }
    }
});

// Webcam monitoring (requires user permission)
let videoElement = document.createElement('video');
let canvasElement = document.createElement('canvas');
let ctx = canvasElement.getContext('2d');
let faceDetectionInterval;

function startWebcamMonitoring() {
    navigator.mediaDevices.getUserMedia({ video: true })
        .then(function(stream) {
            videoElement.srcObject = stream;
            videoElement.play();
            
            // Check for multiple faces periodically
            faceDetectionInterval = setInterval(function() {
                canvasElement.width = videoElement.videoWidth;
                canvasElement.height = videoElement.videoHeight;
                ctx.drawImage(videoElement, 0, 0, canvasElement.width, canvasElement.height);
                
                // In a real implementation, we'd use a face detection API here
                // This is just a placeholder
                if (Math.random() < 0.05) { // Simulate occasional detection
                    logCheatingAttempt('multiple_faces', 'Multiple faces detected in webcam');
                }
            }, 5000);
        })
        .catch(function(err) {
            console.error('Webcam access denied:', err);
            logCheatingAttempt('webcam_blocked', 'User blocked webcam access');
        });
}

// Microphone monitoring (requires user permission)
function startMicrophoneMonitoring() {
    navigator.mediaDevices.getUserMedia({ audio: true })
        .then(function(stream) {
            const audioContext = new AudioContext();
            const microphone = audioContext.createMediaStreamSource(stream);
            const analyser = audioContext.createAnalyser();
            microphone.connect(analyser);
            
            const bufferLength = analyser.frequencyBinCount;
            const dataArray = new Uint8Array(bufferLength);
            
            setInterval(function() {
                analyser.getByteTimeDomainData(dataArray);
                let sum = 0;
                for (let i = 0; i < bufferLength; i++) {
                    sum += dataArray[i];
                }
                const average = sum / bufferLength;
                
                if (average > 150) { // Arbitrary threshold for sound detection
                    logCheatingAttempt('voice_detected', 'Voice/sound detected during exam');
                }
            }, 2000);
        })
        .catch(function(err) {
            console.error('Microphone access denied:', err);
            logCheatingAttempt('mic_blocked', 'User blocked microphone access');
        });
}

// Helper functions
function calculateMouseSpeed(movements) {
    let totalDistance = 0;
    let totalTime = 0;
    
    for (let i = 1; i < movements.length; i++) {
        const dx = movements[i].x - movements[i-1].x;
        const dy = movements[i].y - movements[i-1].y;
        const distance = Math.sqrt(dx*dx + dy*dy);
        const time = (movements[i].time - movements[i-1].time) / 1000; // seconds
        
        totalDistance += distance;
        totalTime += time;
    }
    
    return totalDistance / totalTime; // pixels per second
}

function logCheatingAttempt(type, message) {
    // Send to server
    fetch('log_cheating.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            session_id: currentSessionId, // Should be set in the page
            detection_type: type,
            message: message
        })
    });
}

function warnUser() {
    const warning = document.createElement('div');
    warning.style.position = 'fixed';
    warning.style.top = '20px';
    warning.style.left = '50%';
    warning.style.transform = 'translateX(-50%)';
    warning.style.backgroundColor = 'red';
    warning.style.color = 'white';
    warning.style.padding = '10px 20px';
    warning.style.borderRadius = '5px';
    warning.style.zIndex = '1000';
    warning.textContent = 'WARNING: Unauthorized activity detected. Continued violations may result in session termination.';
    
    document.body.appendChild(warning);
    
    setTimeout(function() {
        document.body.removeChild(warning);
    }, 5000);
}

// Start monitoring when page loads
document.addEventListener('DOMContentLoaded', function() {
    startWebcamMonitoring();
    startMicrophoneMonitoring();
});