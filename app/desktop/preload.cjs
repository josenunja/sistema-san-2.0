const { contextBridge, ipcRenderer } = require('electron');
// A single bounded action. No renderer-controlled paths, commands or general IPC access.
contextBridge.exposeInMainWorld('sasDesktop', {
    saveReceiptPdf: () => ipcRenderer.invoke('sas:save-receipt-pdf'),
});
