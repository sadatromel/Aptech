// Script for app/Views/production/index.twig

let draggedStripData = null;
let draggedStripElem = null;
let activeTrimStrip = null;
let activeTrimMode = null;
let trimStartX = 0;
let trimInitialLeft = 0;
let trimInitialWidth = 0;

document.addEventListener("DOMContentLoaded", function() {
    initFastReactBoard();
    updateUnallocatedCount();
});

function updateUnallocatedCount() {
    const tray = document.getElementById('unallocatedTray');
    const badge = document.getElementById('unallocatedCount');
    if (!tray || !badge) return;
    const remaining = tray.querySelectorAll('.fastreact-strip').length;
    if (remaining > 0) {
        badge.innerText = `${remaining} Order${remaining > 1 ? 's' : ''} Pending`;
        badge.className = "badge bg-secondary rounded-pill";
    } else {
        badge.innerText = `0 Orders Pending`;
        badge.className = "badge bg-success rounded-pill";
        if (!tray.querySelector('.no-pending-msg')) {
            tray.innerHTML = '<span class="text-muted small py-1 no-pending-msg"><i class="fas fa-check-circle text-success me-1"></i>All orders allocated to sewing lines!</span>';
        }
    }
}

function initFastReactBoard() {
    // 1. Setup HTML5 Drag and Drop for Strips
    const strips = document.querySelectorAll(".fastreact-strip");
    const cells = document.querySelectorAll(".fastreact-cell");

    strips.forEach(strip => {
        strip.addEventListener("dragstart", function(e) {
            if (!strip.id) {
                strip.id = 'unallocated-' + Math.random().toString(36).substr(2, 9);
            }
            draggedStripElem = strip;
            draggedStripData = {
                elementId: strip.id,
                planId: strip.dataset.planId || null,
                poId: strip.dataset.poId || null,
                po: strip.dataset.po || 'PO-NEW',
                style: strip.dataset.style || 'Style',
                buyer: strip.dataset.buyer || 'Buyer',
                qty: parseInt(strip.dataset.qty) || 3000,
                duration: (parseInt(strip.dataset.endDay) - parseInt(strip.dataset.startDay) + 1) || 5,
                originLineId: strip.dataset.lineId
            };
            strip.classList.add("dragging-strip");
            e.dataTransfer.setData("text/plain", strip.id);
        });

        strip.addEventListener("dragend", function() {
            strip.classList.remove("dragging-strip");
            draggedStripData = null;
            draggedStripElem = null;
        });

        // Double Click to Edit Strip
        strip.addEventListener("dblclick", function(e) {
            e.stopPropagation();
            openEditStripModal(strip);
        });
    });

    // 2. Setup Drop Targets on Day Cells
    cells.forEach(cell => {
        cell.addEventListener("dragover", function(e) {
            e.preventDefault();
            cell.classList.add("cell-drop-target");
        });

        cell.addEventListener("dragleave", function() {
            cell.classList.remove("cell-drop-target");
        });

        cell.addEventListener("drop", function(e) {
            e.preventDefault();
            cell.classList.remove("cell-drop-target");
            if (!draggedStripData) return;

            const targetLineId = cell.dataset.lineId;
            const targetStartDay = parseInt(cell.dataset.day);
            const duration = draggedStripData.duration || 5;
            const targetEndDay = targetStartDay + duration - 1;
            const newLeft = (targetStartDay - 1) * 45;
            const newWidth = duration * 45;

            let stripElem = draggedStripElem || (draggedStripData.elementId ? document.getElementById(draggedStripData.elementId) : null);

            // If coming from Unallocated Tray or missing planId, create timeline strip and remove tile from Unallocated Tray
            if (!stripElem || !stripElem.dataset.planId || stripElem.closest('#unallocatedTray')) {
                const newPlanId = 'temp-' + Date.now();
                const container = cell.closest('.fastreact-line-timeline');
                const poIdAttr = draggedStripData.poId ? `data-po-id="${draggedStripData.poId}"` : '';
                const html = `
                    <div class="fastreact-strip strip-orange" id="strip-${newPlanId}" draggable="true"
                         data-plan-id="${newPlanId}" data-line-id="${targetLineId}"
                         data-start-day="${targetStartDay}" data-end-day="${targetEndDay}"
                         data-qty="${draggedStripData.qty}" data-po="${draggedStripData.po}"
                         data-style="${draggedStripData.style}" data-buyer="${draggedStripData.buyer}"
                         ${poIdAttr}
                         style="left: ${newLeft}px; width: ${newWidth}px;">
                        <div class="gantt-handle gantt-handle-left" onmousedown="initGanttTrim(event, '${newPlanId}', 'left')"></div>
                        <div class="text-truncate px-2">
                            <div class="fw-bold strip-title">${draggedStripData.po} • ${draggedStripData.style}</div>
                            <small class="opacity-90 strip-sub">${draggedStripData.buyer} • ${draggedStripData.qty.toLocaleString()} Pcs (<span class="strip-rate">${Math.round(draggedStripData.qty / duration).toLocaleString()}</span> pcs/day)</small>
                        </div>
                        <span class="badge bg-light text-dark shadow-sm strip-days-badge">${duration} Days</span>
                        <div class="gantt-handle gantt-handle-right" onmousedown="initGanttTrim(event, '${newPlanId}', 'right')"></div>
                    </div>`;
                container.insertAdjacentHTML('beforeend', html);
                const createdStrip = document.getElementById('strip-' + newPlanId);
                attachSingleStripDrag(createdStrip);

                createdStrip.addEventListener("dblclick", function(evt) {
                    evt.stopPropagation();
                    openEditStripModal(createdStrip);
                });

                // Remove tile from unallocated tray
                if (stripElem && stripElem.closest('#unallocatedTray')) {
                    stripElem.remove();
                } else if (draggedStripData.elementId) {
                    const el = document.getElementById(draggedStripData.elementId);
                    if (el && el.closest('#unallocatedTray')) el.remove();
                }
                updateUnallocatedCount();
            } else {
                // Move existing strip on timeline
                const targetContainer = cell.closest('.fastreact-line-timeline');
                targetContainer.appendChild(stripElem);
                stripElem.style.left = newLeft + 'px';
                stripElem.dataset.lineId = targetLineId;
                stripElem.dataset.startDay = targetStartDay;
                stripElem.dataset.endDay = targetEndDay;
            }
        });
    });
}

function attachSingleStripDrag(strip) {
    strip.addEventListener("dragstart", function(e) {
        draggedStripElem = strip;
        draggedStripData = {
            elementId:    strip.id,
            planId:       strip.dataset.planId  || null,
            poId:         strip.dataset.poId    || null,
            po:           strip.dataset.po      || 'PO-NEW',
            style:        strip.dataset.style   || 'Style',
            buyer:        strip.dataset.buyer   || 'Buyer',
            qty:          parseInt(strip.dataset.qty) || 3000,
            duration:     (parseInt(strip.dataset.endDay) - parseInt(strip.dataset.startDay) + 1) || 5,
            originLineId: strip.dataset.lineId
        };
        strip.classList.add("dragging-strip");
        e.dataTransfer.setData("text/plain", strip.id);
    });
    strip.addEventListener("dragend", function() {
        strip.classList.remove("dragging-strip");
        draggedStripData = null;
        draggedStripElem = null;
    });
}

// 3. Edge Trimming Engine
function initGanttTrim(e, planId, mode) {
    e.stopPropagation();
    e.preventDefault();
    activeTrimStrip = document.getElementById('strip-' + planId);
    if (!activeTrimStrip) return;

    activeTrimMode = mode;
    trimStartX = e.clientX;
    trimInitialLeft = parseInt(activeTrimStrip.style.left) || 0;
    trimInitialWidth = parseInt(activeTrimStrip.style.width) || 180;

    document.addEventListener('mousemove', handleGanttTrimMove);
    document.addEventListener('mouseup', stopGanttTrim);
}

function handleGanttTrimMove(e) {
    if (!activeTrimStrip || !activeTrimMode) return;
    const deltaX = e.clientX - trimStartX;
    const colWidth = 45;

    if (activeTrimMode === 'right') {
        let newWidth = trimInitialWidth + deltaX;
        if (newWidth < colWidth) newWidth = colWidth;
        activeTrimStrip.style.width = newWidth + 'px';

        const durationDays = Math.max(1, Math.round(newWidth / colWidth));
        const startDay = parseInt(activeTrimStrip.dataset.startDay) || 1;
        activeTrimStrip.dataset.endDay = startDay + durationDays - 1;

        updateStripBadgeText(activeTrimStrip, durationDays);
    } else if (activeTrimMode === 'left') {
        let newLeft = trimInitialLeft + deltaX;
        let newWidth = trimInitialWidth - deltaX;
        if (newWidth < colWidth) {
            newWidth = colWidth;
            newLeft = trimInitialLeft + trimInitialWidth - colWidth;
        }
        if (newLeft < 0) newLeft = 0;

        activeTrimStrip.style.left = newLeft + 'px';
        activeTrimStrip.style.width = newWidth + 'px';

        const durationDays = Math.max(1, Math.round(newWidth / colWidth));
        const startDay = Math.round(newLeft / colWidth) + 1;
        activeTrimStrip.dataset.startDay = startDay;
        activeTrimStrip.dataset.endDay = startDay + durationDays - 1;

        updateStripBadgeText(activeTrimStrip, durationDays);
    }
}

function stopGanttTrim() {
    if (!activeTrimStrip) return;
    const colWidth = 45;
    const snappedWidth = Math.max(1, Math.round(parseInt(activeTrimStrip.style.width) / colWidth)) * colWidth;
    const snappedLeft = Math.round(parseInt(activeTrimStrip.style.left) / colWidth) * colWidth;

    activeTrimStrip.style.width = snappedWidth + 'px';
    activeTrimStrip.style.left = snappedLeft + 'px';

    document.removeEventListener('mousemove', handleGanttTrimMove);
    document.removeEventListener('mouseup', stopGanttTrim);
    activeTrimStrip = null;
    activeTrimMode = null;
}

function updateStripBadgeText(strip, durationDays) {
    const qty = parseInt(strip.dataset.qty) || 3000;
    const rate = Math.round(qty / (durationDays > 0 ? durationDays : 1));
    const daysBadge = strip.querySelector('.strip-days-badge');
    const rateSpan = strip.querySelector('.strip-rate');
    if (daysBadge) daysBadge.innerText = durationDays + ' Days';
    if (rateSpan) rateSpan.innerText = rate.toLocaleString();
}

function saveFastReactGantt() {
    const saveBtn = document.getElementById("saveGanttBtn");
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Saving Schedule...';

    const strips = document.querySelectorAll(".fastreact-strip[data-plan-id]");
    const payloadPlans = [];

    strips.forEach(s => {
        const planId   = s.dataset.planId;
        const lineId   = s.dataset.lineId;
        const startDay = parseInt(s.dataset.startDay) || 1;
        const endDay   = parseInt(s.dataset.endDay)   || 7;

        // Dynamic year/month injected from server
        const ganttYear  = pageData.ganttYear;
        const ganttMonth = String(pageData.ganttMonth).padStart(2, '0');
        const startDateStr = `${ganttYear}-${ganttMonth}-${String(startDay).padStart(2,'0')}`;
        const endDateStr   = `${ganttYear}-${ganttMonth}-${String(endDay).padStart(2,'0')}`;

        payloadPlans.push({
            id:         planId,
            line_id:    lineId,
            start_date: startDateStr,
            end_date:   endDateStr,
            quantity:   parseInt(s.dataset.qty) || 3000,
            po_id:      s.dataset.poId   || null,
            po:         s.dataset.po     || '',
            style:      s.dataset.style  || '',
            buyer:      s.dataset.buyer  || ''
        });
    });

    let postUrl = window.location.href;
    if (postUrl.indexOf('action=') === -1) {
        postUrl += (postUrl.indexOf('?') === -1 ? '?' : '&') + 'action=save_gantt_plan';
    }

    fetch(postUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            action: 'save_gantt_plan',
            plans: payloadPlans
        })
    })
    .then(res => {
        if (!res.ok) throw new Error("HTTP " + res.status);
        return res.json();
    })
    .then(data => {
        if (data && data.success) {
            saveBtn.disabled = false;
            saveBtn.className = "btn btn-success btn-sm rounded-pill px-3 shadow-sm";
            saveBtn.innerHTML = '<i class="fas fa-check-circle me-1"></i> Schedule Saved!';
            setTimeout(() => { location.reload(); }, 800);
        } else {
            alert("Failed to save: " + (data ? data.message : "Unknown error"));
            saveBtn.disabled = false;
            saveBtn.className = "btn btn-success btn-sm rounded-pill px-3 shadow-sm";
            saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Schedule';
        }
    })
    .catch(err => {
        console.error("Save error:", err);
        alert("Error saving schedule. Please check server logs.");
        saveBtn.disabled = false;
        saveBtn.className = "btn btn-success btn-sm rounded-pill px-3 shadow-sm";
        saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Schedule';
    });
}
let currentEditingStripElem = null;

function openEditStripModal(strip) {
    currentEditingStripElem = strip;
    document.getElementById('edit_strip_po').value = strip.dataset.po || 'PO-100234';
    document.getElementById('edit_strip_style').value = strip.dataset.style || 'Style';
    document.getElementById('edit_strip_buyer').value = strip.dataset.buyer || 'Buyer';
    document.getElementById('edit_strip_qty').value = strip.dataset.qty || '3000';
    document.getElementById('edit_strip_start').value = strip.dataset.startDay || '1';

    const duration = parseInt(strip.dataset.endDay) - parseInt(strip.dataset.startDay) + 1;
    document.getElementById('edit_strip_duration').value = duration > 0 ? duration : 5;

    if (document.getElementById('edit_strip_line')) {
        document.getElementById('edit_strip_line').value = strip.dataset.lineId || '';
    }

    const editModal = new bootstrap.Modal(document.getElementById('editStripModal'));
    editModal.show();
}

function saveEditedStrip() {
    if (!currentEditingStripElem) return;

    const po = document.getElementById('edit_strip_po').value;
    const style = document.getElementById('edit_strip_style').value;
    const buyer = document.getElementById('edit_strip_buyer').value;
    const qty = parseInt(document.getElementById('edit_strip_qty').value) || 3000;
    const startDay = parseInt(document.getElementById('edit_strip_start').value) || 1;
    const duration = parseInt(document.getElementById('edit_strip_duration').value) || 5;
    const endDay = startDay + duration - 1;
    const lineId = document.getElementById('edit_strip_line').value;

    currentEditingStripElem.dataset.po = po;
    currentEditingStripElem.dataset.style = style;
    currentEditingStripElem.dataset.buyer = buyer;
    currentEditingStripElem.dataset.qty = qty;
    currentEditingStripElem.dataset.startDay = startDay;
    currentEditingStripElem.dataset.endDay = endDay;

    // Reposition strip
    const newLeft = (startDay - 1) * 45;
    const newWidth = duration * 45;
    currentEditingStripElem.style.left = newLeft + 'px';
    currentEditingStripElem.style.width = newWidth + 'px';

    // Move to new line timeline if line changed
    if (lineId && lineId !== currentEditingStripElem.dataset.lineId) {
        const targetRow = document.querySelector(`.fastreact-row[data-line-id="${lineId}"]`);
        if (targetRow) {
            const targetContainer = targetRow.querySelector('.fastreact-line-timeline');
            if (targetContainer) {
                targetContainer.appendChild(currentEditingStripElem);
                currentEditingStripElem.dataset.lineId = lineId;
            }
        }
    }

    updateStripBadgeText(currentEditingStripElem, duration);

    const titleElem = currentEditingStripElem.querySelector('.strip-title');
    const subElem = currentEditingStripElem.querySelector('.strip-sub');
    if (titleElem) titleElem.innerText = `${po} • ${style}`;
    if (subElem) subElem.innerHTML = `${buyer} • ${qty.toLocaleString()} Pcs (<span class="strip-rate">${Math.round(qty/duration).toLocaleString()}</span> pcs/day)`;

    const bsModal = bootstrap.Modal.getInstance(document.getElementById('editStripModal'));
    if (bsModal) bsModal.hide();
}

function removeCurrentStrip() {
    if (!currentEditingStripElem) return;
    const stripToRemove = currentEditingStripElem;
    const planId = stripToRemove.dataset.planId;

    // Close modal first
    const bsModal = bootstrap.Modal.getInstance(document.getElementById('editStripModal'));
    if (bsModal) bsModal.hide();

    // If it's a real DB plan (numeric id), soft-delete via API
    if (planId && /^\d+$/.test(planId)) {
        let postUrl = window.location.href;
        if (postUrl.indexOf('action=') === -1) {
            postUrl += (postUrl.indexOf('?') === -1 ? '?' : '&') + 'action=delete_plan';
        }
        fetch(postUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ action: 'delete_plan', plan_id: parseInt(planId) })
        }).then(r => r.json()).then(data => {
            if (data && data.success) {
                stripToRemove.remove();
                currentEditingStripElem = null;
                // Re-add the PO tile back to unallocated tray if po_id present
                updateUnallocatedCount();
            } else {
                alert('Failed to remove strip: ' + (data ? data.message : 'Unknown error'));
            }
        }).catch(() => {
            // Remove from DOM anyway on network error
            stripToRemove.remove();
            currentEditingStripElem = null;
        });
    } else {
        // Temp strip (not yet saved) — just remove from DOM
        stripToRemove.remove();
        currentEditingStripElem = null;
        updateUnallocatedCount();
    }
}

function splitCurrentStrip() {
    if (!currentEditingStripElem) return;
    const currentQty = parseInt(currentEditingStripElem.dataset.qty) || 3000;
    const currentStart = parseInt(currentEditingStripElem.dataset.startDay) || 1;
    const currentEnd = parseInt(currentEditingStripElem.dataset.endDay) || 7;
    const duration = Math.max(1, currentEnd - currentStart + 1);

    const splitQtyInput = prompt(`Split Order Strip\n\nEnter quantity for the 1st part (Total Order Qty: ${currentQty.toLocaleString()} pcs):`, Math.round(currentQty / 2));
    if (!splitQtyInput) return;

    const splitQty = parseInt(splitQtyInput);
    if (isNaN(splitQty) || splitQty <= 0 || splitQty >= currentQty) {
        alert("Please enter a valid split quantity that is greater than 0 and less than the total quantity (" + currentQty + ").");
        return;
    }

    const remQty = currentQty - splitQty;
    const halfDuration = Math.max(1, Math.floor(duration / 2));
    const newEnd1 = currentStart + halfDuration - 1;
    const newStart2 = newEnd1 + 1;
    const duration2 = Math.max(1, duration - halfDuration);
    const endDay2 = newStart2 + duration2 - 1;

    const po = currentEditingStripElem.dataset.po || 'PO';
    const style = currentEditingStripElem.dataset.style || 'Style';
    const buyer = currentEditingStripElem.dataset.buyer || 'Buyer';

    // 1. Update original strip (Part A)
    currentEditingStripElem.dataset.qty = splitQty;
    currentEditingStripElem.dataset.endDay = newEnd1;
    const colWidth = 45;
    const newWidth1 = halfDuration * colWidth;
    currentEditingStripElem.style.width = newWidth1 + 'px';
    updateStripBadgeText(currentEditingStripElem, halfDuration);

    const titleElem = currentEditingStripElem.querySelector('.strip-title');
    const subElem = currentEditingStripElem.querySelector('.strip-sub');
    if (titleElem) titleElem.innerText = `${po} (A) • ${style}`;
    if (subElem) subElem.innerHTML = `${buyer} • ${splitQty.toLocaleString()} Pcs (<span class="strip-rate">${Math.round(splitQty/halfDuration).toLocaleString()}</span> pcs/day)`;

    // 2. Create second strip (Part B)
    const newPlanId = 'split-' + Date.now();
    const lineId = currentEditingStripElem.dataset.lineId;
    const left2 = (newStart2 - 1) * colWidth;
    const width2 = duration2 * colWidth;

    const container = currentEditingStripElem.closest('.fastreact-line-timeline');
    const html = `
        <div class="fastreact-strip strip-purple" id="strip-${newPlanId}" draggable="true"
             data-plan-id="${newPlanId}" data-line-id="${lineId}"
             data-start-day="${newStart2}" data-end-day="${endDay2}"
             data-qty="${remQty}" data-po="${po} (B)"
             data-style="${style}" data-buyer="${buyer}"
             style="left: ${left2}px; width: ${width2}px;"
             title="PO: ${po} (B) | Buyer: ${buyer} | Style: ${style} | Qty: ${remQty.toLocaleString()} Pcs">
            <div class="gantt-handle gantt-handle-left" onmousedown="initGanttTrim(event, '${newPlanId}', 'left')"></div>
            <div class="text-truncate px-2">
                <div class="fw-bold strip-title">${po} (B) • ${style}</div>
                <small class="opacity-90 strip-sub">${buyer} • ${remQty.toLocaleString()} Pcs (<span class="strip-rate">${Math.round(remQty/duration2).toLocaleString()}</span> pcs/day)</small>
            </div>
            <span class="badge bg-light text-dark shadow-sm strip-days-badge">${duration2} Days</span>
            <div class="gantt-handle gantt-handle-right" onmousedown="initGanttTrim(event, '${newPlanId}', 'right')"></div>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
    const createdStrip = document.getElementById('strip-' + newPlanId);
    attachSingleStripDrag(createdStrip);
    createdStrip.addEventListener("dblclick", function(e) {
        e.stopPropagation();
        openEditStripModal(createdStrip);
    });

    const bsModal = bootstrap.Modal.getInstance(document.getElementById('editStripModal'));
    if (bsModal) bsModal.hide();
}
