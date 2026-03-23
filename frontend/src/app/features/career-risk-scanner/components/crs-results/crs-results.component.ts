import { Component, Input, computed, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { CrsScanResult, CrsScores } from '../../../../core/models/user.model';

@Component({
  selector: 'app-crs-results',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './crs-results.component.html',
  styleUrls: ['./crs-results.component.scss'],
})
export class CrsResultsComponent {
  @Input({ required: true }) result!: CrsScanResult;

  readonly dimensionLabels: Record<string, string> = {
    d1: 'Role Replaceability',
    d2: 'Skill Obsolescence',
    d3: 'Market Demand Mismatch',
    d4: 'Learning & Adaptability Gap',
    d5: 'Visibility & Network Deficit',
    d6: 'Career Stagnation',
  };

  readonly dimensionKeys = ['d1', 'd2', 'd3', 'd4', 'd5', 'd6'] as const;

  getRiskBandColor(band: string): string {
    switch (band?.toLowerCase()) {
      case 'low': return '#48bb78';
      case 'emerging': return '#ecc94b';
      case 'moderate': return '#ed8936';
      case 'high': return '#f56565';
      case 'critical': return '#9b2c2c';
      default: return '#718096';
    }
  }

  getRiskBandClass(band: string): string {
    return 'crs-results__band--' + (band?.toLowerCase() || 'unknown');
  }

  getScoreColor(score: number): string {
    if (score <= 30) return '#48bb78';
    if (score <= 50) return '#ecc94b';
    if (score <= 70) return '#ed8936';
    return '#f56565';
  }

  getScoreClass(score: number): string {
    if (score <= 30) return 'low';
    if (score <= 50) return 'emerging';
    if (score <= 70) return 'moderate';
    return 'high';
  }

  getDimensionScore(key: string): number {
    const scores = this.result.scores as unknown as Record<string, number>;
    return scores[key] ?? 0;
  }

  getGaugeCircumference(): number {
    return 2 * Math.PI * 54; // radius = 54
  }

  getGaugeOffset(): number {
    const circumference = this.getGaugeCircumference();
    const score = this.result.scores.final_risk_score;
    return circumference - (score / 100) * circumference;
  }
}
