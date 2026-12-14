/// Production API root used by the employee app.
///
/// Override for staging or a local backend without touching code:
///   flutter run --dart-define=API_BASE_URL=http://10.0.2.2:12000/api/v1
const String kDefaultApiBaseUrl = String.fromEnvironment(
  'API_BASE_URL',
  defaultValue: 'https://attendance.maggadit-projects.com/api/v1',
);
