const totalAmountInput = document.querySelector("#totalAmount");
const paidAmountInput = document.querySelector("#paidAmount");
const remainingAmountInput = document.querySelector("#remainingAmount");
const totalOutput = document.querySelector("#liveTotal");
const motionPreference = window.matchMedia("(prefers-reduced-motion: reduce)");

function prefersReducedMotion() {
    return motionPreference.matches;
}

function formatMoney(value) {
    return `${value.toFixed(2)} $`;
}

function updateTotal() {
    const totalAmount = Number(totalAmountInput?.value || 0);
    const paidAmount = Number(paidAmountInput?.value || 0);
    const remaining = Math.max(0, totalAmount - paidAmount);

    if (remainingAmountInput) {
        remainingAmountInput.value = remaining.toFixed(2);
    }
    if (totalOutput) {
        totalOutput.textContent = formatMoney(remaining);
    }
}

[totalAmountInput, paidAmountInput].forEach((input) => {
    input?.addEventListener("input", updateTotal);
});

document.querySelectorAll(".upload-button input").forEach((input) => {
    const button = input.closest(".upload-button");
    const textNode = button ? Array.from(button.childNodes).find((node) => node.nodeType === Node.TEXT_NODE && node.nodeValue.trim() !== "") : null;

    input.addEventListener("change", () => {
        if (!button || !textNode) {
            return;
        }

        button.classList.toggle("has-file", input.files.length > 0);
        textNode.nodeValue = input.files.length > 0 ? button.dataset.selectedLabel : button.dataset.defaultLabel;
    });
});

function printInvoice(index) {
    const target = document.getElementById(`print-invoice-${index}`);
    if (!target) {
        return;
    }

    const lang = document.documentElement.lang || "ar";
    const dir = document.documentElement.dir || "rtl";
    const printTitle = lang === "ar" ? "طباعة الفاتورة" : "Invoice print";

    const frame = document.createElement("iframe");
    frame.setAttribute("title", printTitle);
    frame.style.position = "fixed";
    frame.style.inset = "auto 0 0 auto";
    frame.style.width = "0";
    frame.style.height = "0";
    frame.style.border = "0";
    document.body.appendChild(frame);

    const printDocument = frame.contentWindow?.document;
    if (!printDocument) {
        document.body.removeChild(frame);
        window.print();
        return;
    }

    const stylesheetLinks = Array.from(document.querySelectorAll('link[rel="stylesheet"]'))
        .map((link) => `<link rel="stylesheet" href="${link.href}">`)
        .join("");
    printDocument.open();
    printDocument.write(`<!doctype html>
<html lang="${lang}" dir="${dir}">
<head>
    <meta charset="utf-8">
    <title>${printTitle}</title>
    ${stylesheetLinks}
    <style>
        @page { size: A5 portrait; margin: 0; }
        html,
        body {
            width: 148mm;
            height: 209mm;
            margin: 0;
            overflow: hidden;
            background: #ffffff;
        }
        .print-sheet {
            display: flex;
            justify-content: center;
            width: 148mm;
            height: 209mm;
            padding: 0;
            overflow: hidden;
        }
        .invoice-paper {
            width: 148mm !important;
            height: 209mm !important;
            min-height: 0 !important;
            margin: 0 auto;
            padding: 8mm;
            border: 0;
            border-radius: 0;
            overflow: hidden;
            box-shadow: none;
        }
        .invoice-paper-header { min-height: 24mm; gap: 7mm; }
        .invoice-brand h3 { font-size: 24px; }
        .invoice-logo-box { width: 24mm; height: 24mm; flex-basis: 24mm; }
        .invoice-rule { height: 3px; margin: 5mm 0; border-top-width: 2px; }
        .invoice-party-line { gap: 7mm; margin-top: 5mm; }
        .invoice-party-line div { gap: 2mm; padding: 3mm 0; }
        .invoice-party-line span { font-size: 13px; }
        .invoice-party-line strong { font-size: 17px; }
        .invoice-number-line { margin: 4mm 0 2mm; font-size: 12px; }
        .invoice-payment-status { margin-bottom: 3mm; }
        .invoice-payment-status .status-pill { min-height: 20px; padding: 1px 8px; font-size: 11px; }
        .invoice-details div { padding: 3mm 0; }
        .invoice-description-preview { margin-top: 4mm; }
        .invoice-description-preview h4 { margin-bottom: 2mm; font-size: 14px; }
        .invoice-description-preview div {
            min-height: 44mm !important;
            max-height: 52mm;
            padding: 3mm;
            font-size: 12px;
            line-height: 1.35;
            overflow: hidden;
        }
        .invoice-description-watermark-logo {
            width: min(62mm, 62%);
            max-height: 36mm;
        }
        .invoice-description-watermark-text {
            font-size: 24px;
        }
        .invoice-money-row { gap: 3mm; margin-top: 5mm; }
        .invoice-money-row div { min-height: 17mm; padding: 3mm; gap: 1mm; }
        .invoice-money-row span { font-size: 11px; }
        .invoice-money-row strong { font-size: 13px; }
        .invoice-money-row .money-total { border-width: 1px; box-shadow: none; }
        .invoice-money-row .money-total strong { font-size: 18px; }
        .invoice-money-row .money-total span { font-size: 12px; }
        @media print {
            body * { visibility: visible !important; }
            .print-sheet, .print-sheet * { visibility: visible !important; }
            .print-sheet,
            .invoice-paper {
                break-after: avoid;
                page-break-after: avoid;
            }
        }
    </style>
</head>
<body>
    <main class="print-sheet">${target.innerHTML}</main>
</body>
</html>`);
    printDocument.close();

    const runPrint = () => {
        const images = Array.from(printDocument.images).filter((image) => !image.complete);
        const imagePromises = images.map((image) => new Promise((resolve) => {
            image.addEventListener("load", resolve, { once: true });
            image.addEventListener("error", resolve, { once: true });
        }));

        Promise.all(imagePromises).then(() => {
            frame.contentWindow?.focus();
            frame.contentWindow?.print();
            setTimeout(() => {
                frame.remove();
            }, 1000);
        });
    };

    if (frame.contentWindow?.document.readyState === "complete") {
        setTimeout(runPrint, 100);
    } else {
        frame.addEventListener("load", runPrint, { once: true });
    }
}

function getInvoiceViewFitParts(panel) {
    const body = panel?.querySelector(".invoice-view-body");
    const paper = body?.querySelector(".invoice-paper");
    if (!body || !paper) {
        return null;
    }

    let frame = paper.closest(".invoice-view-fit-frame");
    if (!frame) {
        frame = document.createElement("div");
        frame.className = "invoice-view-fit-frame";
        paper.parentNode.insertBefore(frame, paper);
        frame.appendChild(paper);
    }

    return { body, frame, paper };
}

function fitInvoicePaperToView(panel) {
    const parts = getInvoiceViewFitParts(panel);
    if (!parts) {
        return;
    }

    const { body, frame, paper } = parts;
    paper.style.transform = "";
    frame.style.width = "";
    frame.style.height = "";

    const availableWidth = Math.max(280, body.clientWidth - 32);
    const availableHeight = Math.max(280, body.clientHeight - 32);
    const paperWidth = Math.max(paper.scrollWidth, paper.offsetWidth, 1);
    const paperHeight = Math.max(paper.scrollHeight, paper.offsetHeight, 1);
    const scale = Math.min(1, availableWidth / paperWidth, availableHeight / paperHeight);

    frame.style.width = `${Math.ceil(paperWidth * scale)}px`;
    frame.style.height = `${Math.ceil(paperHeight * scale)}px`;
    paper.style.transform = `scale(${scale})`;
}

function scheduleInvoicePaperFit(panel) {
    requestAnimationFrame(() => {
        fitInvoicePaperToView(panel);
        requestAnimationFrame(() => fitInvoicePaperToView(panel));
    });
}

function setupInvoiceViewWindow(modal) {
    const panel = modal?.querySelector(".invoice-view-panel");
    if (!panel) {
        return;
    }

    panel.classList.remove("is-windowed", "is-dragging", "is-resizing");
    panel.querySelector(".invoice-view-resize-handle")?.remove();
    panel.removeAttribute("style");
    getInvoiceViewFitParts(panel);
    scheduleInvoicePaperFit(panel);
}

function openInvoiceView(index) {
    const modal = document.getElementById(`invoice-view-${index}`);
    if (!modal) {
        return;
    }

    modal.hidden = false;
    modal.classList.remove("is-closing");
    setupInvoiceViewWindow(modal);
    document.body.classList.add("modal-open");
    requestAnimationFrame(() => {
        modal.classList.add("is-open");
        scheduleInvoicePaperFit(modal.querySelector(".invoice-view-panel"));
    });
    modal.querySelector(".invoice-view-actions [data-close-invoice-view]")?.focus?.();
}

function closeInvoiceView(modal) {
    if (!modal) {
        return;
    }

    const finishClose = () => {
        modal.hidden = true;
        modal.classList.remove("is-open", "is-closing");
        if (!document.querySelector(".invoice-view-modal:not([hidden])")) {
            document.body.classList.remove("modal-open");
        }
    };

    if (prefersReducedMotion()) {
        finishClose();
        return;
    }

    modal.classList.remove("is-open");
    modal.classList.add("is-closing");
    window.setTimeout(finishClose, 180);
}

document.querySelectorAll("[data-close-invoice-view]").forEach((button) => {
    button.addEventListener("click", () => {
        closeInvoiceView(button.closest(".invoice-view-modal"));
    });
});

window.addEventListener("resize", () => {
    document.querySelectorAll(".invoice-view-modal:not([hidden]) .invoice-view-panel").forEach(scheduleInvoicePaperFit);
});

window.addEventListener("keydown", (event) => {
    if (event.key !== "Escape") {
        return;
    }

    document.querySelectorAll(".invoice-view-modal:not([hidden])").forEach((modal) => {
        closeInvoiceView(modal);
    });
});

updateTotal();

function setupInterfacePolish() {
    document.documentElement.classList.add("js-ready");

    const revealTargets = document.querySelectorAll(
        ".topbar, .notice, .panel, .metric, .action-card, .customer-card, .customer-hero"
    );

    if (!prefersReducedMotion() && "IntersectionObserver" in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add("is-visible");
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.12 });

        revealTargets.forEach((target, index) => {
            target.classList.add("reveal-in");
            target.style.transitionDelay = `${Math.min(index * 35, 260)}ms`;
            observer.observe(target);
        });
    } else {
        revealTargets.forEach((target) => {
            target.classList.add("is-visible");
        });
    }

    const pressTargets = document.querySelectorAll(
        "button, .whatsapp-action, .secondary-button, .customer-open, .customer-edit-collapse summary, .action-btn, .table-whatsapp"
    );

    pressTargets.forEach((target) => {
        target.addEventListener("pointerdown", (event) => {
            if (prefersReducedMotion()) {
                return;
            }

            const rect = target.getBoundingClientRect();
            const ring = document.createElement("span");
            ring.className = "press-ring";
            ring.style.left = `${event.clientX - rect.left}px`;
            ring.style.top = `${event.clientY - rect.top}px`;
            target.appendChild(ring);
            ring.addEventListener("animationend", () => ring.remove(), { once: true });
        });
    });
}

setupInterfacePolish();
