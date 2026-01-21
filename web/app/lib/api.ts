import axios from 'axios';

const api = axios.create({
  baseURL: process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000',
  withCredentials: true,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
});

export interface Service {
  id: string;
  name: string;
  duration_minutes: number;
  price_cents: number;
}

export interface AvailabilitySlot {
  staff_id: string;
  name: string;
  slots: string[];
}

export interface AvailabilityResponse {
  date: string;
  service_id: string;
  timezone: string;
  staff: AvailabilitySlot[];
}

export interface AppointmentRequest {
  service_id: string;
  staff_id: string;
  start_at: string;
  customer: {
    name: string;
    phone?: string;
    email?: string;
  };
  notes?: string;
}

export interface AppointmentResponse {
  id: string;
  service_id: string;
  staff_id: string;
  customer_id: string;
  start_at: string;
  end_at: string;
  status: string;
  notes?: string;
}

export const publicApi = {
  getServices: async (slug: string): Promise<Service[]> => {
    const response = await api.get<Service[]>(`/api/public/salons/${slug}/services`);
    return response.data;
  },

  getAvailability: async (
    slug: string,
    serviceId: string,
    date: string
  ): Promise<AvailabilityResponse> => {
    const response = await api.get<AvailabilityResponse>(
      `/api/public/salons/${slug}/availability`,
      {
        params: { service_id: serviceId, date },
      }
    );
    return response.data;
  },

  createAppointment: async (
    slug: string,
    data: AppointmentRequest
  ): Promise<AppointmentResponse> => {
    const response = await api.post<AppointmentResponse>(
      `/api/public/salons/${slug}/appointments`,
      data
    );
    return response.data;
  },
};
