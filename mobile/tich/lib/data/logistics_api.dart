import 'api_client.dart';

class LogisticsApi {
  LogisticsApi(this._client);

  final ApiClient _client;

  Future<Map<String, dynamic>> dashboard({bool fresh = false}) =>
      _client.get('/logistics/dashboard', bypassDedupe: fresh);

  Future<Map<String, dynamic>> sidebarNotifications({bool fresh = false}) =>
      _client.get('/logistics/sidebar-notifications', bypassDedupe: fresh);

  Future<Map<String, dynamic>> tripRequests({
    String? status,
    int page = 1,
    int perPage = 25,
  }) =>
      _client.get('/logistics/trip-requests', query: {
        'page': '$page',
        'per_page': '$perPage',
        if (status != null && status.isNotEmpty) 'status': status,
      });

  Future<Map<String, dynamic>> tripRequest(int id) =>
      _client.get('/logistics/trip-requests/$id');

  Future<Map<String, dynamic>> driverApproveTrip(int id) =>
      _client.post('/logistics/trip-requests/$id/driver-approve');

  Future<Map<String, dynamic>> completeTrip(int id, {String? notes}) =>
      _client.post('/logistics/trip-requests/$id/complete', body: {
        if (notes != null && notes.isNotEmpty) 'completion_notes': notes,
      });
}