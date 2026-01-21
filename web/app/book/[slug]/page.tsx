'use client';

import { useEffect, useState } from 'react';
import { publicApi, Service, AvailabilityResponse, AppointmentRequest } from '@/app/lib/api';

interface BookingPageProps {
  params: {
    slug: string;
  };
}

export default function BookingPage({ params }: BookingPageProps) {
  const { slug } = params;
  const [services, setServices] = useState<Service[]>([]);
  const [selectedService, setSelectedService] = useState<Service | null>(null);
  const [availability, setAvailability] = useState<AvailabilityResponse | null>(null);
  const [selectedSlot, setSelectedSlot] = useState<{ staffId: string; slot: string } | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState(false);
  const [customerForm, setCustomerForm] = useState({
    name: '',
    phone: '',
    email: '',
    notes: '',
  });

  // Load services on mount
  useEffect(() => {
    publicApi
      .getServices(slug)
      .then(setServices)
      .catch((err) => setError(err.response?.data?.error || 'Failed to load services'));
  }, [slug]);

  // Load availability when service is selected
  useEffect(() => {
    if (!selectedService) {
      setAvailability(null);
      return;
    }

    const today = new Date().toISOString().split('T')[0];
    setLoading(true);
    setError(null);

    publicApi
      .getAvailability(slug, selectedService.id, today)
      .then(setAvailability)
      .catch((err) => setError(err.response?.data?.error || 'Failed to load availability'))
      .finally(() => setLoading(false));
  }, [slug, selectedService]);

  const handleServiceSelect = (service: Service) => {
    setSelectedService(service);
    setSelectedSlot(null);
    setSuccess(false);
  };

  const handleSlotSelect = (staffId: string, slot: string) => {
    setSelectedSlot({ staffId, slot });
    setSuccess(false);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!selectedService || !selectedSlot) return;

    if (!customerForm.name || (!customerForm.phone && !customerForm.email)) {
      setError('Name and either phone or email are required');
      return;
    }

    setLoading(true);
    setError(null);

    try {
      const appointmentData: AppointmentRequest = {
        service_id: selectedService.id,
        staff_id: selectedSlot.staffId,
        start_at: selectedSlot.slot,
        customer: {
          name: customerForm.name,
          phone: customerForm.phone || undefined,
          email: customerForm.email || undefined,
        },
        notes: customerForm.notes || undefined,
      };

      await publicApi.createAppointment(slug, appointmentData);
      setSuccess(true);
      setSelectedSlot(null);
      setCustomerForm({ name: '', phone: '', email: '', notes: '' });
    } catch (err: any) {
      if (err.response?.status === 409) {
        setError(
          `Time slot is already booked. Conflict: ${err.response.data.conflict?.start_at || 'Unknown'}`
        );
      } else {
        setError(err.response?.data?.error || 'Failed to create appointment');
      }
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="min-h-screen bg-gray-50 py-8 px-4">
      <div className="max-w-4xl mx-auto">
        <h1 className="text-3xl font-bold text-gray-900 mb-8">Book Appointment</h1>

        {error && (
          <div className="mb-4 p-4 bg-red-50 border border-red-200 rounded-md text-red-800">
            {error}
          </div>
        )}

        {success && (
          <div className="mb-4 p-4 bg-green-50 border border-green-200 rounded-md text-green-800">
            Appointment booked successfully!
          </div>
        )}

        {/* Service Selection */}
        {!selectedService && (
          <div className="mb-8">
            <h2 className="text-xl font-semibold mb-4">Select a Service</h2>
            <div className="grid gap-4 md:grid-cols-2">
              {services.map((service) => (
                <button
                  key={service.id}
                  onClick={() => handleServiceSelect(service)}
                  className="p-6 bg-white rounded-lg shadow hover:shadow-md transition-shadow text-left"
                >
                  <h3 className="font-semibold text-lg mb-2">{service.name}</h3>
                  <p className="text-gray-600">
                    Duration: {service.duration_minutes} minutes
                  </p>
                  <p className="text-gray-600">
                    Price: ${(service.price_cents / 100).toFixed(2)}
                  </p>
                </button>
              ))}
            </div>
          </div>
        )}

        {/* Availability Selection */}
        {selectedService && !selectedSlot && (
          <div className="mb-8">
            <button
              onClick={() => {
                setSelectedService(null);
                setAvailability(null);
              }}
              className="mb-4 text-blue-600 hover:text-blue-800"
            >
              ← Back to services
            </button>
            <h2 className="text-xl font-semibold mb-4">
              Select a Time Slot for {selectedService.name}
            </h2>

            {loading && <p className="text-gray-600">Loading availability...</p>}

            {availability && (
              <div className="space-y-6">
                {availability.staff.map((staff) => (
                  <div key={staff.staff_id} className="bg-white rounded-lg shadow p-6">
                    <h3 className="font-semibold text-lg mb-4">{staff.name}</h3>
                    {staff.slots.length === 0 ? (
                      <p className="text-gray-500">No available slots</p>
                    ) : (
                      <div className="grid grid-cols-2 md:grid-cols-4 gap-2">
                        {staff.slots.map((slot) => {
                          const slotDate = new Date(slot);
                          const timeStr = slotDate.toLocaleTimeString('en-US', {
                            hour: '2-digit',
                            minute: '2-digit',
                            timeZone: availability.timezone,
                          });
                          return (
                            <button
                              key={slot}
                              onClick={() => handleSlotSelect(staff.staff_id, slot)}
                              className="p-3 border border-gray-300 rounded hover:bg-blue-50 hover:border-blue-500 transition-colors"
                            >
                              {timeStr}
                            </button>
                          );
                        })}
                      </div>
                    )}
                  </div>
                ))}
              </div>
            )}
          </div>
        )}

        {/* Booking Form */}
        {selectedSlot && (
          <div className="bg-white rounded-lg shadow p-6">
            <button
              onClick={() => setSelectedSlot(null)}
              className="mb-4 text-blue-600 hover:text-blue-800"
            >
              ← Back to time slots
            </button>
            <h2 className="text-xl font-semibold mb-4">Confirm Booking</h2>

            <form onSubmit={handleSubmit} className="space-y-4">
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">
                  Name <span className="text-red-500">*</span>
                </label>
                <input
                  type="text"
                  required
                  value={customerForm.name}
                  onChange={(e) => setCustomerForm({ ...customerForm, name: e.target.value })}
                  className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">
                  Phone
                </label>
                <input
                  type="tel"
                  value={customerForm.phone}
                  onChange={(e) => setCustomerForm({ ...customerForm, phone: e.target.value })}
                  className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">
                  Email
                </label>
                <input
                  type="email"
                  value={customerForm.email}
                  onChange={(e) => setCustomerForm({ ...customerForm, email: e.target.value })}
                  className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">
                  Notes (optional)
                </label>
                <textarea
                  value={customerForm.notes}
                  onChange={(e) => setCustomerForm({ ...customerForm, notes: e.target.value })}
                  rows={3}
                  className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
              </div>

              <div className="pt-4">
                <button
                  type="submit"
                  disabled={loading}
                  className="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 disabled:bg-gray-400 disabled:cursor-not-allowed"
                >
                  {loading ? 'Booking...' : 'Confirm Booking'}
                </button>
              </div>
            </form>
          </div>
        )}
      </div>
    </div>
  );
}
