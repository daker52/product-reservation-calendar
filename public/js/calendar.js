(function () {
	'use strict';

	document.querySelectorAll('.prc-calendar-widget').forEach(initWidget);

	function initWidget(widget) {
		const calendarId = widget.dataset.calendarId;
		const nonce = widget.dataset.nonce;
		const advanceDays = parseInt(widget.dataset.advanceDays, 10) || 30;
		const successMessage = widget.dataset.successMessage || '';

		const daysGrid = widget.querySelector('.prc-days-grid');
		const currentMonthEl = widget.querySelector('.prc-current-month');
		const slotsSection = widget.querySelector('.prc-slots-section');
		const slotsGrid = widget.querySelector('.prc-slots-grid');
		const bookingForm = widget.querySelector('.prc-booking-form');
		const form = widget.querySelector('.prc-form');
		const messageEl = widget.querySelector('.prc-message');
		const loadingEl = widget.querySelector('.prc-loading');
		const selectedSlotEl = widget.querySelector('.prc-selected-slot');
		const calendarBody = widget.querySelector('.prc-calendar-body');

		let currentDate = new Date();
		let selectedDate = null;
		let selectedSlot = null;
		let availabilityByMonth = {};
		let availabilityRequestId = 0;
		let viewedYear = null;
		let viewedMonth = null;

		const months = (typeof prcData !== 'undefined' && prcData.i18n && prcData.i18n.months) || [
			'Leden', 'Únor', 'Březen', 'Duben', 'Květen', 'Červen',
			'Červenec', 'Srpen', 'Září', 'Říjen', 'Listopad', 'Prosinec'
		];

		renderCalendar();

		widget.querySelector('.prc-prev-month').addEventListener('click', function () {
			currentDate.setMonth(currentDate.getMonth() - 1);
			renderCalendar();
		});

		widget.querySelector('.prc-next-month').addEventListener('click', function () {
			currentDate.setMonth(currentDate.getMonth() + 1);
			renderCalendar();
		});

		widget.querySelector('.prc-back-to-slots').addEventListener('click', function () {
			bookingForm.style.display = 'none';
			slotsSection.style.display = 'block';
			calendarBody.style.display = 'block';
		});

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			submitBooking();
		});

		function monthKey(year, monthIndex) {
			return year + '-' + String(monthIndex + 1).padStart(2, '0');
		}

		function renderCalendar() {
			const year = currentDate.getFullYear();
			const month = currentDate.getMonth();
			const key = monthKey(year, month);

			viewedYear = year;
			viewedMonth = month;
			currentMonthEl.textContent = months[month] + ' ' + year;
			daysGrid.innerHTML = '';

			const firstDay = new Date(year, month, 1);
			let startDay = firstDay.getDay() - 1;
			if (startDay < 0) startDay = 6;

			const daysInMonth = new Date(year, month + 1, 0).getDate();
			const today = new Date();
			today.setHours(0, 0, 0, 0);

			const maxDate = new Date();
			maxDate.setHours(0, 0, 0, 0);
			maxDate.setDate(maxDate.getDate() + advanceDays);

			for (let i = 0; i < startDay; i++) {
				const empty = document.createElement('span');
				empty.className = 'prc-day prc-empty';
				daysGrid.appendChild(empty);
			}

			for (let day = 1; day <= daysInMonth; day++) {
				const btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'prc-day';
				btn.textContent = day;

				const dateObj = new Date(year, month, day);
				const dateStr = formatDate(dateObj);

				if (dateObj < today) {
					btn.classList.add('prc-past');
					btn.disabled = true;
				} else if (dateObj > maxDate) {
					btn.disabled = true;
				} else {
					if (dateObj.getTime() === today.getTime()) {
						btn.classList.add('prc-today');
					}
					btn.dataset.date = dateStr;
					btn.addEventListener('click', function () {
						selectDate(dateStr, btn);
					});
				}

				if (selectedDate === dateStr) {
					btn.classList.add('prc-selected');
				}

				daysGrid.appendChild(btn);
			}

			if (availabilityByMonth[key]) {
				applyMonthAvailability(key, availabilityByMonth[key]);
			}

			loadMonthAvailability(year, month + 1, key);
		}

		function applyMonthAvailability(key, data) {
			if (key !== monthKey(viewedYear, viewedMonth)) {
				return;
			}

			const fullDates = data.full_dates || [];
			const bookedDates = data.booked_dates || [];

			daysGrid.querySelectorAll('.prc-day[data-date]').forEach(function (btn) {
				const dateStr = btn.dataset.date;
				const wasPast = btn.classList.contains('prc-past');
				const beyondMax = btn.disabled && !btn.classList.contains('prc-day-full') && !wasPast;

				btn.classList.remove('prc-day-full', 'prc-day-booked');
				btn.title = '';

				if (fullDates.indexOf(dateStr) !== -1) {
					btn.classList.add('prc-day-full');
					btn.disabled = true;
					btn.title = (prcData.i18n && prcData.i18n.dayFull) || 'Obsazeno';
				} else if (bookedDates.indexOf(dateStr) !== -1) {
					btn.classList.add('prc-day-booked');
					btn.title = (prcData.i18n && prcData.i18n.dayBooked) || 'Částečně obsazeno';
					if (!wasPast && !beyondMax) {
						btn.disabled = false;
					}
				} else if (!wasPast && !beyondMax) {
					btn.disabled = false;
				}
			});
		}

		function loadMonthAvailability(year, month, key) {
			const requestId = ++availabilityRequestId;

			const formData = new FormData();
			formData.append('action', 'prc_get_month_availability');
			formData.append('nonce', nonce);
			formData.append('calendar_id', calendarId);
			formData.append('year', year);
			formData.append('month', month);

			fetch(prcData.ajaxUrl, {
				method: 'POST',
				body: formData,
				credentials: 'same-origin'
			})
				.then(function (r) { return r.json(); })
				.then(function (response) {
					if (requestId !== availabilityRequestId) {
						return;
					}
					if (!response.success) {
						return;
					}

					const data = {
						full_dates: response.data.full_dates || [],
						booked_dates: response.data.booked_dates || []
					};

					availabilityByMonth[key] = data;
					applyMonthAvailability(key, data);
				})
				.catch(function () {});
		}

		function invalidateAvailability(dateStr) {
			if (!dateStr) {
				availabilityByMonth = {};
				return;
			}

			const parts = dateStr.split('-');
			if (parts.length >= 2) {
				delete availabilityByMonth[parts[0] + '-' + parts[1]];
			}
		}

		function markDayFull(dateStr) {
			const parts = dateStr.split('-');
			const key = parts.length >= 2 ? parts[0] + '-' + parts[1] : null;

			if (key) {
				if (!availabilityByMonth[key]) {
					availabilityByMonth[key] = { full_dates: [], booked_dates: [] };
				}
				if (availabilityByMonth[key].full_dates.indexOf(dateStr) === -1) {
					availabilityByMonth[key].full_dates.push(dateStr);
				}
				if (availabilityByMonth[key].booked_dates.indexOf(dateStr) === -1) {
					availabilityByMonth[key].booked_dates.push(dateStr);
				}
			}

			const btn = daysGrid.querySelector('.prc-day[data-date="' + dateStr + '"]');
			if (btn) {
				btn.classList.add('prc-day-full');
				btn.classList.remove('prc-day-booked', 'prc-selected');
				btn.disabled = true;
				btn.title = (prcData.i18n && prcData.i18n.dayFull) || 'Obsazeno';
			}
		}

		function selectDate(dateStr, btn) {
			if (btn.disabled || btn.classList.contains('prc-day-full')) {
				return;
			}

			selectedDate = dateStr;
			selectedSlot = null;

			daysGrid.querySelectorAll('.prc-day').forEach(function (d) {
				d.classList.remove('prc-selected');
			});
			btn.classList.add('prc-selected');

			loadSlots(dateStr, btn);
		}

		function loadSlots(dateStr, dayBtn) {
			slotsSection.style.display = 'block';
			slotsGrid.innerHTML = '';
			bookingForm.style.display = 'none';
			showLoading(true);

			const formData = new FormData();
			formData.append('action', 'prc_get_slots');
			formData.append('nonce', nonce);
			formData.append('calendar_id', calendarId);
			formData.append('date', dateStr);

			fetch(prcData.ajaxUrl, {
				method: 'POST',
				body: formData,
				credentials: 'same-origin'
			})
				.then(function (r) { return r.json(); })
				.then(function (response) {
					showLoading(false);
					if (!response.success) {
						showError(response.data && response.data.message ? response.data.message : prcData.i18n.error);
						return;
					}

					const slots = response.data.slots || [];
					if (slots.length === 0) {
						slotsGrid.innerHTML = '<p class="prc-no-slots">' + escapeHtml(prcData.i18n.noSlots) + '</p>';
						if (dayBtn) {
							markDayFull(dateStr);
						}
						return;
					}

					slots.forEach(function (slot) {
						const btn = document.createElement('button');
						btn.type = 'button';
						btn.className = 'prc-slot-btn' + (slot.whole_day ? ' prc-slot-whole-day' : '');
						btn.textContent = slot.label;
						btn.addEventListener('click', function () {
							selectSlot(slot, btn);
						});
						slotsGrid.appendChild(btn);
					});
				})
				.catch(function () {
					showLoading(false);
					showError(prcData.i18n.error);
				});
		}

		function selectSlot(slot, btn) {
			selectedSlot = slot;
			slotsGrid.querySelectorAll('.prc-slot-btn').forEach(function (b) {
				b.classList.remove('prc-selected');
			});
			btn.classList.add('prc-selected');

			form.querySelector('[name="booking_date"]').value = selectedDate;
			form.querySelector('[name="time_start"]').value = slot.start;
			form.querySelector('[name="time_end"]').value = slot.end;

			selectedSlotEl.textContent = prcData.i18n.selectedSlot + ': ' + formatDateDisplay(selectedDate) + ', ' + slot.label;

			slotsSection.style.display = 'none';
			calendarBody.style.display = 'none';
			bookingForm.style.display = 'block';
			hideMessage();
		}

		function submitBooking() {
			const submitBtn = form.querySelector('[type="submit"]');
			const bookedDate = selectedDate;
			submitBtn.disabled = true;
			showLoading(true);
			hideMessage();

			const formData = new FormData(form);
			formData.append('action', 'prc_create_booking');
			formData.append('nonce', nonce);
			formData.append('calendar_id', calendarId);

			fetch(prcData.ajaxUrl, {
				method: 'POST',
				body: formData,
				credentials: 'same-origin'
			})
				.then(function (r) { return r.json(); })
				.then(function (response) {
					showLoading(false);
					submitBtn.disabled = false;

					if (!response.success) {
						showError(response.data && response.data.message ? response.data.message : prcData.i18n.error);
						return;
					}

					bookingForm.style.display = 'none';
					calendarBody.style.display = 'block';
					showSuccess(response.data.message || successMessage);
					form.reset();
					selectedSlot = null;
					invalidateAvailability(bookedDate);
					renderCalendar();
				})
				.catch(function () {
					showLoading(false);
					submitBtn.disabled = false;
					showError(prcData.i18n.error);
				});
		}

		function formatDate(d) {
			const y = d.getFullYear();
			const m = String(d.getMonth() + 1).padStart(2, '0');
			const day = String(d.getDate()).padStart(2, '0');
			return y + '-' + m + '-' + day;
		}

		function formatDateDisplay(dateStr) {
			const parts = dateStr.split('-');
			return parts[2] + '. ' + parts[1] + '. ' + parts[0];
		}

		function showLoading(show) {
			loadingEl.style.display = show ? 'block' : 'none';
		}

		function showSuccess(msg) {
			messageEl.textContent = msg;
			messageEl.className = 'prc-message prc-success';
			messageEl.style.display = 'block';
		}

		function showError(msg) {
			messageEl.textContent = msg;
			messageEl.className = 'prc-message prc-error';
			messageEl.style.display = 'block';
		}

		function hideMessage() {
			messageEl.style.display = 'none';
		}

		function escapeHtml(text) {
			const div = document.createElement('div');
			div.textContent = text;
			return div.innerHTML;
		}
	}
})();
