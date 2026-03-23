import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { CreateOrderResponse, RazorpayVerifyRequest, VerifyPaymentResponse } from '../models/user.model';

@Injectable({
  providedIn: 'root'
})
export class PaymentService {
  private readonly apiUrl = environment.apiUrl;
  private http = inject(HttpClient);

  createOrder(plan: string): Observable<CreateOrderResponse> {
    return this.http.post<CreateOrderResponse>(`${this.apiUrl}/payment/create-order`, { plan });
  }

  verifyPayment(data: RazorpayVerifyRequest): Observable<VerifyPaymentResponse> {
    return this.http.post<VerifyPaymentResponse>(`${this.apiUrl}/payment/verify`, data);
  }
}
