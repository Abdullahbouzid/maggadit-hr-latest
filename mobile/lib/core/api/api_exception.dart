class ApiException implements Exception {
  ApiException(
    this.message, {
    this.statusCode,
    this.reason,
    this.context,
  });

  final String message;
  final int? statusCode;
  final String? reason;
  final Map<String, dynamic>? context;

  bool get isUnauthorized => statusCode == 401;

  @override
  String toString() => message;
}
