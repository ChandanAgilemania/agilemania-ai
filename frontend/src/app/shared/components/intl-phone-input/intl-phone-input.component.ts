import {
  Component,
  ElementRef,
  ViewChild,
  AfterViewInit,
  OnDestroy,
  forwardRef,
  Input,
  Output,
  EventEmitter,
} from '@angular/core';
import {
  ControlValueAccessor,
  NG_VALUE_ACCESSOR,
} from '@angular/forms';
import intlTelInput from 'intl-tel-input';

@Component({
  selector: 'app-intl-phone-input',
  standalone: true,
  template: `
    <div class="intl-phone-wrapper">
      <input
        #phoneInput
        type="tel"
        class="intl-phone-input"
        [placeholder]="placeholder"
        [disabled]="isDisabled"
      />
    </div>
  `,
  styles: [`
    .intl-phone-wrapper {
      width: 100%;
    }
    .intl-phone-input {
      width: 100%;
      padding: 0.75rem 0.75rem 0.75rem 52px;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      font-size: 0.95rem;
      color: #1a202c;
      background: #fff;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .intl-phone-input:focus {
      outline: none;
      border-color: #667eea;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.15);
    }
    .intl-phone-input:disabled {
      background: #f7fafc;
      color: #a0aec0;
      cursor: not-allowed;
    }
    :host ::ng-deep .iti {
      width: 100%;
    }
    :host ::ng-deep .iti__flag-container {
      z-index: 2;
    }
  `],
  providers: [
    {
      provide: NG_VALUE_ACCESSOR,
      useExisting: forwardRef(() => IntlPhoneInputComponent),
      multi: true,
    },
  ],
})
export class IntlPhoneInputComponent
  implements ControlValueAccessor, AfterViewInit, OnDestroy
{
  @ViewChild('phoneInput', { static: false }) phoneInputRef!: ElementRef<HTMLInputElement>;

  @Input() placeholder = 'Phone number';
  @Input() initialCountry = 'in';
  @Output() countryChange = new EventEmitter<string>();

  private itiInstance: ReturnType<typeof intlTelInput> | null = null;
  isDisabled = false;

  private onChange: (value: string) => void = () => {};
  private onTouched: () => void = () => {};
  private pendingValue: string | null = null;
  private pendingCountryDialCode: string | null = null;

  ngAfterViewInit(): void {
    this.initIntlTelInput();
  }

  ngOnDestroy(): void {
    if (this.itiInstance) {
      this.itiInstance.destroy();
    }
  }

  private initIntlTelInput(): void {
    if (!this.phoneInputRef) return;

    const input = this.phoneInputRef.nativeElement;

    this.itiInstance = intlTelInput(input, {
      initialCountry: this.initialCountry as never,
      separateDialCode: true,
      formatOnDisplay: true,
      nationalMode: true,
    });

    // If we had a pending value, set it now using the library's API
    if (this.pendingValue !== null) {
      this.itiInstance.setNumber(this.pendingValue);
      this.pendingValue = null;
    }

    // If we had a pending country code, set it now
    if (this.pendingCountryDialCode !== null) {
      this.applyCountryByDialCode(this.pendingCountryDialCode);
      this.pendingCountryDialCode = null;
    }

    // Listen for input changes
    input.addEventListener('input', () => {
      this.onChange(input.value);
    });

    input.addEventListener('blur', () => {
      this.onTouched();
    });

    // Listen for country change
    input.addEventListener('countrychange', () => {
      const countryData = this.itiInstance?.getSelectedCountryData();
      if (countryData?.dialCode) {
        this.countryChange.emit(`+${countryData.dialCode}`);
      }
    });

    // Emit initial country code
    setTimeout(() => {
      const countryData = this.itiInstance?.getSelectedCountryData();
      if (countryData?.dialCode) {
        this.countryChange.emit(`+${countryData.dialCode}`);
      }
    }, 100);
  }

  writeValue(value: string | null): void {
    if (this.itiInstance) {
      // Use the library's setNumber() so it properly updates internal state
      this.itiInstance.setNumber(value || '');
    } else if (this.phoneInputRef?.nativeElement) {
      this.phoneInputRef.nativeElement.value = value || '';
    } else {
      this.pendingValue = value || '';
    }
  }

  registerOnChange(fn: (value: string) => void): void {
    this.onChange = fn;
  }

  registerOnTouched(fn: () => void): void {
    this.onTouched = fn;
  }

  setDisabledState(isDisabled: boolean): void {
    this.isDisabled = isDisabled;
  }

  /**
   * Set the country by dial code (e.g., "+91", "+1").
   */
  setCountryByDialCode(dialCode: string): void {
    if (!dialCode) return;

    if (!this.itiInstance) {
      // Library not ready yet — queue it
      this.pendingCountryDialCode = dialCode;
      return;
    }

    this.applyCountryByDialCode(dialCode);
  }

  /**
   * Internal: apply country selection using the official getCountryData() API.
   */
  private applyCountryByDialCode(dialCode: string): void {
    if (!this.itiInstance) return;
    const code = dialCode.replace('+', '');
    // Use the official static API to get country data
    const countries = intlTelInput.getCountryData();
    const country = countries.find(c => c.dialCode === code);
    if (country) {
      this.itiInstance.setCountry(country.iso2 as never);
    }
  }
}
