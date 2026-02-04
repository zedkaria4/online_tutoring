// server.js
const express = require('express');
const http = require('http');
const socketIo = require('socket.io');

const app = express();
const server = http.createServer(app);
const io = socketIo(server, {
    cors: {
        origin: "*",
        methods: ["GET", "POST"]
    }
});

const rooms = {};

io.on('connection', (socket) => {
    console.log('New client connected');

    socket.on('join-room', (roomId) => {
        socket.join(roomId);
        console.log(`User joined room: ${roomId}`);
    });

    socket.on('drawing', (data) => {
        const roomId = Object.keys(socket.rooms)[1]; // الحصول على roomId
        socket.to(roomId).emit('drawing', data); // إرسال لجميع العملاء في الغرفة ما عدا المرسل
    });

    socket.on('clear', () => {
        const roomId = Object.keys(socket.rooms)[1];
        socket.to(roomId).emit('clear');
    });

    socket.on('disconnect', () => {
        console.log('Client disconnected');
    });
});

const PORT = process.env.PORT || 3000;
server.listen(PORT, () => {
    console.log(`Whiteboard server running on port ${PORT}`);
});