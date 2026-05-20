const { app, BrowserWindow } = require('electron');

function createWindow() {
  const win = new BrowserWindow({
    width: 1000,
    height: 700,
  });

  win.loadFile('http://localhost/BAGD'); // or your localhost URL
}

app.whenReady().then(createWindow);