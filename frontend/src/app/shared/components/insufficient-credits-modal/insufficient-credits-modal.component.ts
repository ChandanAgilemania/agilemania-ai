import { Component, EventEmitter, Input, Output } from '@angular/core';

@Component({
  selector: 'app-insufficient-credits-modal',
  standalone: true,
  template: `
    <div class="modal-overlay" (click)="close.emit()">
      <div class="modal" (click)="$event.stopPropagation()">
        <div class="modal__header">
          <h3 class="modal__title">Insufficient Credits</h3>
          <button class="modal__close" (click)="close.emit()">&times;</button>
        </div>
        <div class="modal__body">
          <div class="modal__icon">⚡</div>
          <p class="modal__text">
            You need <strong>{{ creditsRequired }}</strong> credit{{ creditsRequired > 1 ? 's' : '' }} to download this report,
            but you only have <strong>{{ creditsAvailable }}</strong>.
          </p>
          <p class="modal__subtext">Upgrade your plan to get more credits and unlock all features.</p>
        </div>
        <div class="modal__actions">
          <button class="modal__btn modal__btn--secondary" (click)="close.emit()">Cancel</button>
          <button class="modal__btn modal__btn--primary" (click)="upgrade.emit()">Upgrade Plan</button>
        </div>
      </div>
    </div>
  `,
  styles: [`
    .modal-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.5);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 1000;
    }

    .modal {
      background: #fff;
      border-radius: 16px;
      padding: 2rem;
      max-width: 420px;
      width: 90%;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
    }

    .modal__header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.5rem;
    }

    .modal__title {
      font-size: 1.25rem;
      font-weight: 700;
      color: #1a202c;
    }

    .modal__close {
      background: none;
      border: none;
      font-size: 1.5rem;
      color: #718096;
      cursor: pointer;
      padding: 0;
      line-height: 1;
    }

    .modal__body {
      text-align: center;
      margin-bottom: 1.5rem;
    }

    .modal__icon {
      font-size: 3rem;
      margin-bottom: 1rem;
    }

    .modal__text {
      color: #1a202c;
      font-size: 1rem;
      margin-bottom: 0.5rem;
    }

    .modal__subtext {
      color: #718096;
      font-size: 0.875rem;
    }

    .modal__actions {
      display: flex;
      gap: 0.75rem;
      justify-content: flex-end;
    }

    .modal__btn {
      padding: 0.625rem 1.25rem;
      border-radius: 8px;
      font-size: 0.875rem;
      font-weight: 600;
      cursor: pointer;
      border: none;
      transition: all 0.2s ease;
    }

    .modal__btn--secondary {
      background: #edf2f7;
      color: #4a5568;
    }

    .modal__btn--secondary:hover {
      background: #e2e8f0;
    }

    .modal__btn--primary {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: #fff;
    }

    .modal__btn--primary:hover {
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }
  `],
})
export class InsufficientCreditsModalComponent {
  @Input() creditsAvailable = 0;
  @Input() creditsRequired = 1;
  @Output() close = new EventEmitter<void>();
  @Output() upgrade = new EventEmitter<void>();
}
