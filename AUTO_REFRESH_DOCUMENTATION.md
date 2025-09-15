# Auto-Refresh System Documentation

## Overview

The auto-refresh system provides real-time monitoring and updates for new transactions in the Financial Assistance Disbursement Tracker. It automatically detects new transactions and updates the dashboard with visual indicators and notifications.

## Features

### 🔄 Real-Time Monitoring
- **Automatic Detection**: Checks for new transactions every 10 seconds
- **Smart Polling**: Only updates when new transactions are detected
- **Efficient API**: Uses optimized endpoint to minimize server load

### 🎨 Visual Indicators
- **Animated Updates**: Grand total scales and glows when updated
- **Category Highlights**: Updated amounts flash with yellow background
- **Status Indicators**: Pulsing green dot shows system is active
- **Progress Animations**: Cards pulse and elements flash on updates

### 🔔 Notification System
- **Toast Notifications**: Slide-in notifications for new transactions
- **Browser Notifications**: Native browser notifications (with permission)
- **Activity Panel**: Persistent notification history
- **Sound Alerts**: Optional audio notifications

### ⚙️ Control Features
- **Toggle Control**: Start/pause auto-refresh with button
- **Interval Adjustment**: Configurable refresh intervals
- **Visibility Handling**: Pauses when tab is hidden, resumes when visible
- **Status Display**: Real-time status in sidebar

## Technical Implementation

### AutoRefreshSystem Class

The core functionality is implemented in a JavaScript class that manages:

```javascript
class AutoRefreshSystem {
    constructor() {
        this.refreshInterval = 10000; // 10 seconds
        this.lastTransactionCount = 0;
        this.lastTransactionAmount = 0;
        this.lastCheckTime = null;
        this.isActive = true;
        this.refreshTimer = null;
        this.notificationQueue = [];
    }
}
```

### Key Methods

#### `checkForNewTransactions()`
- Calls the API endpoint to check for new transactions
- Compares current totals with last known values
- Triggers updates and notifications when changes detected

#### `handleNewTransactions(newAmount, newCount, data)`
- Processes new transaction data
- Shows notifications and animations
- Updates dashboard display

#### `animateDashboardUpdate(data)`
- Applies visual animations to updated elements
- Scales grand total with glow effect
- Pulses cards and flashes status indicators

### API Endpoint

#### `check_new_transactions`
**URL**: `api/assistance_api.php?action=check_new_transactions`

**Parameters**:
- `last_amount`: Last known total amount
- `last_count`: Last known transaction count
- `last_check`: Timestamp of last check

**Response**:
```json
{
    "success": true,
    "message": "New transactions detected",
    "data": {
        "has_new_transactions": true,
        "new_amount": 1500.00,
        "new_count": 2,
        "current_total_amount": 5000.00,
        "current_total_count": 10,
        "recent_transactions": [...],
        "category_breakdown": [...],
        "timestamp": "2024-01-15 14:30:25"
    }
}
```

## Usage

### Starting the System

The auto-refresh system starts automatically when the dashboard loads:

```javascript
// Initialize auto-refresh system
autoRefreshSystem = new AutoRefreshSystem();
```

### Manual Control

Users can control the system through the UI:

1. **Toggle Button**: Click the play/pause button in the Daily Ceiling Monitoring section
2. **Status Indicator**: Green pulsing dot in sidebar shows system is active
3. **Interval Display**: Shows current refresh interval (e.g., "10s")

### Testing

Use the test script to simulate new transactions:

1. Open `test_auto_refresh.php` in your browser
2. Create test transactions using the form or quick action buttons
3. Watch the dashboard auto-refresh and show notifications

## Configuration

### Refresh Interval

Default: 10 seconds (10,000ms)

To change the interval:
```javascript
autoRefreshSystem.setRefreshInterval(5000); // 5 seconds
```

### Notification Settings

The system automatically requests browser notification permission and shows:
- Toast notifications (always)
- Browser notifications (if permission granted)
- Activity panel (persistent)

## Visual Effects

### Animations

1. **Grand Total Update**:
   - Scales to 110% with green glow
   - Returns to normal size after 300ms

2. **Category Amount Updates**:
   - Yellow background highlight
   - Fades back to normal after 1 second

3. **Status Indicators**:
   - Pulsing green dot when active
   - Gray dot when paused

4. **Card Animations**:
   - Processed Today card pulses on updates
   - Daily ceiling status flashes 3 times

### CSS Animations

```css
@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

@keyframes flash {
    0%, 50%, 100% { opacity: 1; }
    25%, 75% { opacity: 0.3; }
}

@keyframes bounce {
    0%, 20%, 53%, 80%, 100% { transform: translate3d(0,0,0); }
    40%, 43% { transform: translate3d(0,-8px,0); }
    70% { transform: translate3d(0,-4px,0); }
    90% { transform: translate3d(0,-2px,0); }
}
```

## Performance Considerations

### Optimizations

1. **Efficient Polling**: Only checks for changes, doesn't reload full data
2. **Smart Updates**: Only updates DOM elements that have changed
3. **Visibility Handling**: Pauses when tab is hidden to save resources
4. **Debounced Updates**: Prevents rapid-fire updates

### Server Load

- Minimal database queries
- Optimized SQL with proper indexing
- Cached results where possible
- Efficient JSON responses

## Browser Compatibility

### Supported Features

- **Modern Browsers**: Chrome, Firefox, Safari, Edge (latest versions)
- **Notifications**: Requires HTTPS for browser notifications
- **Animations**: CSS3 animations with fallbacks

### Fallbacks

- Graceful degradation for older browsers
- Manual refresh button always available
- Basic functionality without animations

## Troubleshooting

### Common Issues

1. **Auto-refresh not working**:
   - Check browser console for errors
   - Verify API endpoint is accessible
   - Ensure JavaScript is enabled

2. **Notifications not showing**:
   - Check browser notification permissions
   - Verify HTTPS connection for browser notifications
   - Check if notifications are blocked

3. **Performance issues**:
   - Increase refresh interval
   - Check for JavaScript errors
   - Monitor network requests

### Debug Mode

Enable debug logging:
```javascript
console.log('Auto-refresh status:', autoRefreshSystem.getStatus());
```

## Security Considerations

### API Security

- Input validation on all parameters
- SQL injection prevention
- Rate limiting considerations
- CORS headers properly set

### Data Privacy

- No sensitive data in notifications
- Minimal data in API responses
- Secure transmission (HTTPS recommended)

## Future Enhancements

### Planned Features

1. **WebSocket Support**: Real-time bidirectional communication
2. **Push Notifications**: Service worker for background notifications
3. **Custom Intervals**: User-configurable refresh rates
4. **Filter Options**: Category-specific notifications
5. **Historical Data**: Transaction history in activity panel

### Performance Improvements

1. **Connection Pooling**: Optimize database connections
2. **Caching Layer**: Redis/Memcached for frequently accessed data
3. **CDN Integration**: Static asset optimization
4. **Lazy Loading**: Load data on demand

## Support

For issues or questions about the auto-refresh system:

1. Check the browser console for errors
2. Verify API endpoint accessibility
3. Test with the provided test script
4. Review this documentation

The system is designed to be robust and user-friendly, providing real-time updates while maintaining good performance and user experience.
