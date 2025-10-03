/**
 * Seat Hold System JavaScript
 * Handles seat holds, waitlists, and dynamic pricing
 */

class HoldSystem {
    constructor() {
        this.activeHolds = new Map();
        this.holdTimers = new Map();
        this.currentShowtimeId = null;
        this.currentSeats = [];
        this.pricingData = null;
        this.i18n = window.i18n || {};
        
        this.init();
    }

    init() {
        this.bindEvents();
        this.loadActiveHolds();
        this.startHoldTimers();
    }

    bindEvents() {
        // Hold button events
        document.addEventListener('click', (e) => {
            if (e.target.matches('.hold-seat-btn')) {
                this.handleHoldSeat(e);
            }
            if (e.target.matches('.confirm-hold-btn')) {
                this.handleConfirmHold(e);
            }
            if (e.target.matches('.release-hold-btn')) {
                this.handleReleaseHold(e);
            }
            if (e.target.matches('.join-waitlist-btn')) {
                this.handleJoinWaitlist(e);
            }
        });

        // Seat selection events
        document.addEventListener('click', (e) => {
            if (e.target.matches('.seat-available')) {
                this.handleSeatSelection(e);
            }
        });

        // Pricing calculation on seat selection
        document.addEventListener('seatSelectionChanged', (e) => {
            this.calculatePricing(e.detail.showtimeId, e.detail.seatIds);
        });
    }

    async handleHoldSeat(e) {
        const showtimeId = parseInt(e.target.dataset.showtimeId);
        const selectedSeats = this.getSelectedSeats();
        
        if (selectedSeats.length === 0) {
            this.showAlert('Please select seats first', 'warning');
            return;
        }

        try {
            const response = await fetch('/public/api/hold/create.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    showtime_id: showtimeId,
                    seat_ids: selectedSeats,
                    hold_duration: 10
                })
            });

            const result = await response.json();
            
            if (result.success) {
                this.showHoldModal(result);
                this.loadActiveHolds();
            } else {
                this.showAlert(result.message, 'error');
            }
        } catch (error) {
            this.showAlert('Failed to create hold', 'error');
        }
    }

    async handleConfirmHold(e) {
        const holdToken = e.target.dataset.holdToken;
        
        try {
            const response = await fetch('/public/api/hold/confirm.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    hold_token: holdToken,
                    payment_method: 'CASH_AT_RECEPTION'
                })
            });

            const result = await response.json();
            
            if (result.success) {
                this.showAlert('Booking confirmed successfully!', 'success');
                this.closeHoldModal();
                this.loadActiveHolds();
                // Redirect to booking confirmation page
                window.location.href = `/public/booking.php?id=${result.booking_id}`;
            } else {
                this.showAlert(result.message, 'error');
            }
        } catch (error) {
            this.showAlert('Failed to confirm booking', 'error');
        }
    }

    async handleReleaseHold(e) {
        const holdToken = e.target.dataset.holdToken;
        
        try {
            const response = await fetch('/public/api/hold/release.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    hold_token: holdToken
                })
            });

            const result = await response.json();
            
            if (result.success) {
                this.showAlert('Hold released successfully', 'success');
                this.closeHoldModal();
                this.loadActiveHolds();
            } else {
                this.showAlert(result.message, 'error');
            }
        } catch (error) {
            this.showAlert('Failed to release hold', 'error');
        }
    }

    async handleJoinWaitlist(e) {
        const showtimeId = parseInt(e.target.dataset.showtimeId);
        const seatsRequested = parseInt(e.target.dataset.seatsRequested || 1);
        
        try {
            const response = await fetch('/public/api/waitlist/join.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    showtime_id: showtimeId,
                    seats_requested: seatsRequested
                })
            });

            const result = await response.json();
            
            if (result.success) {
                this.showAlert('Successfully joined waitlist', 'success');
                this.closeWaitlistModal();
            } else {
                this.showAlert(result.message, 'error');
            }
        } catch (error) {
            this.showAlert('Failed to join waitlist', 'error');
        }
    }

    async calculatePricing(showtimeId, seatIds) {
        if (seatIds.length === 0) {
            this.updatePricingDisplay(null);
            return;
        }

        try {
            const response = await fetch(`/public/api/pricing/calculate.php?showtime_id=${showtimeId}&seat_ids=${seatIds.join(',')}`);
            const result = await response.json();
            
            if (result.success) {
                this.pricingData = result.data;
                this.updatePricingDisplay(result.data);
            }
        } catch (error) {
            console.error('Failed to calculate pricing:', error);
        }
    }

    updatePricingDisplay(pricingData) {
        const pricingContainer = document.getElementById('pricing-display');
        if (!pricingContainer) return;

        if (!pricingData) {
            pricingContainer.innerHTML = '';
            return;
        }

        const multiplier = pricingData.multiplier;
        const explanation = pricingData.explanation;
        
        let html = `
            <div class="pricing-breakdown">
                <div class="pricing-row">
                    <span>Base Price:</span>
                    <span>PKR ${pricingData.base_price.toFixed(2)}</span>
                </div>
        `;

        if (multiplier > 1.0) {
            html += `
                <div class="pricing-row">
                    <span>Dynamic Pricing:</span>
                    <span class="text-warning">+${((multiplier - 1) * 100).toFixed(0)}% (${explanation})</span>
                </div>
            `;
        }

        html += `
                <div class="pricing-row total">
                    <span><strong>Total:</strong></span>
                    <span><strong>PKR ${pricingData.final_price.toFixed(2)}</strong></span>
                </div>
            </div>
        `;

        pricingContainer.innerHTML = html;
    }

    showHoldModal(holdData) {
        const modal = document.getElementById('holdModal');
        if (!modal) {
            this.createHoldModal();
        }

        const modalElement = document.getElementById('holdModal');
        const holdToken = holdData.hold_token;
        const expiresIn = holdData.expires_in_minutes;

        // Update modal content
        modalElement.querySelector('.hold-token').textContent = holdToken;
        modalElement.querySelector('.expires-in').textContent = expiresIn;
        modalElement.querySelector('.confirm-hold-btn').dataset.holdToken = holdToken;
        modalElement.querySelector('.release-hold-btn').dataset.holdToken = holdToken;

        // Show modal
        const bsModal = new bootstrap.Modal(modalElement);
        bsModal.show();

        // Start countdown timer
        this.startHoldCountdown(holdToken, expiresIn);
    }

    createHoldModal() {
        const modalHTML = `
            <div class="modal fade" id="holdModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Hold seats — confirm within <span class="expires-in">10</span> minutes</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="hold-details">
                                <p><strong>Hold Token:</strong> <span class="hold-token"></span></p>
                                <p><strong>Time Remaining:</strong> <span class="countdown-timer"></span></p>
                                <div class="pricing-display" id="pricing-display"></div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary release-hold-btn" data-hold-token="">Release Hold</button>
                            <button type="button" class="btn btn-danger confirm-hold-btn" data-hold-token="">Confirm Booking</button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHTML);
    }

    startHoldCountdown(holdToken, minutes) {
        let seconds = minutes * 60;
        
        const updateCountdown = () => {
            const mins = Math.floor(seconds / 60);
            const secs = seconds % 60;
            
            const countdownElement = document.querySelector('.countdown-timer');
            if (countdownElement) {
                countdownElement.textContent = `${mins}:${secs.toString().padStart(2, '0')}`;
            }

            if (seconds <= 0) {
                this.handleHoldExpired(holdToken);
                return;
            }

            seconds--;
            setTimeout(updateCountdown, 1000);
        };

        updateCountdown();
    }

    handleHoldExpired(holdToken) {
        this.showAlert('Your hold expired. Seats were released.', 'warning');
        this.closeHoldModal();
        this.loadActiveHolds();
    }

    closeHoldModal() {
        const modal = document.getElementById('holdModal');
        if (modal) {
            const bsModal = bootstrap.Modal.getInstance(modal);
            if (bsModal) {
                bsModal.hide();
            }
        }
    }

    showWaitlistModal(showtimeId, seatsRequested = 1) {
        const modal = document.getElementById('waitlistModal');
        if (!modal) {
            this.createWaitlistModal();
        }

        const modalElement = document.getElementById('waitlistModal');
        modalElement.querySelector('.join-waitlist-btn').dataset.showtimeId = showtimeId;
        modalElement.querySelector('.join-waitlist-btn').dataset.seatsRequested = seatsRequested;

        const bsModal = new bootstrap.Modal(modalElement);
        bsModal.show();
    }

    createWaitlistModal() {
        const modalHTML = `
            <div class="modal fade" id="waitlistModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Join Waitlist</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p>This showtime is sold out. Join the waitlist to be notified when seats become available.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-danger join-waitlist-btn" data-showtime-id="" data-seats-requested="1">Join Waitlist</button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHTML);
    }

    closeWaitlistModal() {
        const modal = document.getElementById('waitlistModal');
        if (modal) {
            const bsModal = bootstrap.Modal.getInstance(modal);
            if (bsModal) {
                bsModal.hide();
            }
        }
    }

    async loadActiveHolds() {
        // This would typically fetch from an API endpoint
        // For now, we'll use localStorage to simulate
        const holds = JSON.parse(localStorage.getItem('activeHolds') || '[]');
        this.activeHolds = new Map(holds.map(hold => [hold.token, hold]));
        this.updateHoldDisplay();
    }

    updateHoldDisplay() {
        const holdsContainer = document.getElementById('active-holds');
        if (!holdsContainer) return;

        if (this.activeHolds.size === 0) {
            holdsContainer.innerHTML = '<p class="text-muted">No active holds</p>';
            return;
        }

        let html = '';
        for (const [token, hold] of this.activeHolds) {
            html += `
                <div class="hold-item" data-token="${token}">
                    <div class="hold-info">
                        <strong>${hold.movieTitle}</strong>
                        <small class="text-muted">${hold.showtime}</small>
                    </div>
                    <div class="hold-actions">
                        <button class="btn btn-sm btn-success confirm-hold-btn" data-hold-token="${token}">Confirm</button>
                        <button class="btn btn-sm btn-outline-danger release-hold-btn" data-hold-token="${token}">Release</button>
                    </div>
                </div>
            `;
        }

        holdsContainer.innerHTML = html;
    }

    getSelectedSeats() {
        // This should integrate with your existing seat selection system
        const selectedSeats = document.querySelectorAll('.seat.selected');
        return Array.from(selectedSeats).map(seat => parseInt(seat.dataset.seatId));
    }

    handleSeatSelection(e) {
        const seat = e.target;
        const seatId = parseInt(seat.dataset.seatId);
        
        if (seat.classList.contains('selected')) {
            seat.classList.remove('selected');
        } else {
            seat.classList.add('selected');
        }

        // Trigger pricing calculation
        const showtimeId = parseInt(document.querySelector('[data-showtime-id]')?.dataset.showtimeId);
        const selectedSeats = this.getSelectedSeats();
        
        document.dispatchEvent(new CustomEvent('seatSelectionChanged', {
            detail: { showtimeId, seatIds: selectedSeats }
        }));
    }

    showAlert(message, type = 'info') {
        // Create or update alert element
        let alertElement = document.getElementById('hold-alert');
        if (!alertElement) {
            alertElement = document.createElement('div');
            alertElement.id = 'hold-alert';
            alertElement.className = 'alert alert-dismissible fade show position-fixed';
            alertElement.style.cssText = 'top: 20px; right: 20px; z-index: 9999;';
            document.body.appendChild(alertElement);
        }

        alertElement.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
        alertElement.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;

        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            if (alertElement) {
                const bsAlert = new bootstrap.Alert(alertElement);
                bsAlert.close();
            }
        }, 5000);
    }

    startHoldTimers() {
        // Start timers for active holds
        for (const [token, hold] of this.activeHolds) {
            if (hold.expiresAt) {
                const expiresAt = new Date(hold.expiresAt).getTime();
                const now = Date.now();
                const remainingMs = expiresAt - now;
                
                if (remainingMs > 0) {
                    setTimeout(() => {
                        this.handleHoldExpired(token);
                    }, remainingMs);
                }
            }
        }
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.holdSystem = new HoldSystem();
});

// Export for use in other scripts
window.HoldSystem = HoldSystem;
