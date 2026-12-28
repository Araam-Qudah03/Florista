/// An advance booking (car decoration, opening stand) as GET /bookings gives it. Labels arrive translated.
class Booking {
  Booking.fromJson(Map<String, dynamic> json)
    : reference = json['reference'],
      product = json['product'] ?? '',
      imageUrl = json['image_url'],
      date = DateTime.parse(json['date']),
      time = json['time'] ?? '',
      whenLabel = json['when_label'] ?? '',
      dayLabel = json['day_label'] ?? '',
      timeLabel = json['time_label'] ?? '',
      requestedLabel = json['requested_label'],
      customerName = json['customer_name'] ?? '',
      customerPhone = json['customer_phone'] ?? '',
      notes = json['notes'],
      status = json['status'] ?? '',
      statusLabel = json['status_label'] ?? '',
      next = [for (final step in (json['next'] as List?) ?? []) (status: step['status'] as String, label: step['label'] as String)],
      canMove = json['can_move'] == true,
      whatsappUrl = json['whatsapp_url'] ?? '',
      history = [
        for (final entry in (json['history'] as List?) ?? [])
          (
            at: DateTime.tryParse('${entry['at']}')?.toLocal(),
            status: '${entry['status']}',
            label: '${entry['status_label']}',
            by: entry['by'] as String?,
          ),
      ];

  final String reference;
  final String product;
  final String? imageUrl;
  final DateTime date;
  final String time;
  final String whenLabel;
  final String dayLabel;
  final String timeLabel;

  /// What the customer first asked for, when the shop moved the booking.
  final String? requestedLabel;
  final String customerName;
  final String customerPhone;
  final String? notes;
  final String status;
  final String statusLabel;

  /// The buttons this account may press.
  final List<({String status, String label})> next;
  final bool canMove;
  final String whatsappUrl;
  final List<({DateTime? at, String status, String label, String? by})> history;

  bool get isPending => status == 'pending';
  bool get isSuggested => status == 'suggested';
}

/// One time of a day: free, full, blocked or soon (already passed).
class BookingTime {
  BookingTime.fromJson(Map<String, dynamic> json) : time = json['time'], label = json['label'] ?? '', state = json['state'] ?? '';

  final String time;
  final String label;
  final String state;

  bool get free => state == 'free';
}

/// A day or time closed for new bookings.
class ClosedTime {
  ClosedTime.fromJson(Map<String, dynamic> json) : id = json['id'], label = json['label'] ?? '', reason = json['reason'];

  final int id;
  final String label;
  final String? reason;
}
