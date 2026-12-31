export {};
declare global {
    interface Window {
        sasDesktop?: { saveReceiptPdf: () => Promise<{ saved: boolean }> };
    }
}
