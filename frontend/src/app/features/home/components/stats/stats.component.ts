import { Component } from '@angular/core';

@Component({
  selector: 'app-stats',
  standalone: true,
  templateUrl: './stats.component.html',
  styleUrl: './stats.component.scss'
})
export class StatsComponent {
  stats = [
    { value: '10K+', label: 'Professionals Helped' },
    { value: '95%', label: 'Interview Success Rate' },
    { value: '4.9', label: 'User Rating', hasStar: true },
    { value: '6', label: 'Career Paths' }
  ];
}
