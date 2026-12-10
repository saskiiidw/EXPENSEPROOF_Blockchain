// SPDX-License-Identifier: MIT
pragma solidity ^0.8.28;

/**
 * @title ExpenseProof
 * @notice Stores immutable SHA-256 cryptographic proofs of financial transactions.
 *         No sensitive financial amounts, names, or descriptions are stored on-chain.
 */
contract ExpenseProof {
    struct TransactionProof {
        string transactionId;
        bytes32 dataHash;
        uint256 timestamp;
        address registeredBy;
        bool exists;
    }

    address public owner;
    mapping(address => bool) public authorizedRegistrars;
    mapping(string => TransactionProof) private records;
    string[] private transactionIds;

    event TransactionRegistered(
        string indexed transactionIdIndexed,
        string transactionId,
        bytes32 dataHash,
        uint256 timestamp,
        address indexed registeredBy
    );

    event RegistrarUpdated(address indexed registrar, bool authorized);

    error UnauthorizedCaller(address caller);
    error InvalidAddress();
    error InvalidTransactionId();
    error InvalidDataHash();
    error TransactionAlreadyRegistered(string transactionId);
    error IndexOutOfBounds(uint256 index, uint256 total);

    modifier onlyOwner() {
        if (msg.sender != owner) {
            revert UnauthorizedCaller(msg.sender);
        }
        _;
    }

    modifier onlyAuthorized() {
        if (!authorizedRegistrars[msg.sender]) {
            revert UnauthorizedCaller(msg.sender);
        }
        _;
    }

    constructor() {
        owner = msg.sender;
        authorizedRegistrars[msg.sender] = true;
        emit RegistrarUpdated(msg.sender, true);
    }

    /**
     * @notice Authorizes or revokes a registrar wallet address.
     */
    function setRegistrar(address registrar, bool authorized) external onlyOwner {
        if (registrar == address(0)) {
            revert InvalidAddress();
        }
        authorizedRegistrars[registrar] = authorized;
        emit RegistrarUpdated(registrar, authorized);
    }

    /**
     * @notice Registers a unique transaction ID and its SHA-256 hash on-chain.
     *         Existing records cannot be overwritten or deleted.
     */
    function registerTransaction(
        string calldata transactionId,
        bytes32 dataHash
    ) external onlyAuthorized {
        if (bytes(transactionId).length == 0) {
            revert InvalidTransactionId();
        }
        if (dataHash == bytes32(0)) {
            revert InvalidDataHash();
        }
        if (records[transactionId].exists) {
            revert TransactionAlreadyRegistered(transactionId);
        }

        records[transactionId] = TransactionProof({
            transactionId: transactionId,
            dataHash: dataHash,
            timestamp: block.timestamp,
            registeredBy: msg.sender,
            exists: true
        });

        transactionIds.push(transactionId);

        emit TransactionRegistered(
            transactionId,
            transactionId,
            dataHash,
            block.timestamp,
            msg.sender
        );
    }

    /**
     * @notice Checks whether a transaction ID is already registered on-chain.
     */
    function transactionExists(string calldata transactionId) external view returns (bool) {
        return records[transactionId].exists;
    }

    /**
     * @notice Retrieves the stored proof record for a given transaction ID.
     */
    function getTransaction(
        string calldata transactionId
    ) external view returns (TransactionProof memory) {
        return records[transactionId];
    }

    /**
     * @notice Verifies whether a candidate SHA-256 hash matches the on-chain proof.
     */
    function verifyTransactionHash(
        string calldata transactionId,
        bytes32 candidateHash
    ) external view returns (bool exists, bool matches) {
        TransactionProof storage proof = records[transactionId];
        if (!proof.exists) {
            return (false, false);
        }
        return (true, proof.dataHash == candidateHash);
    }

    /**
     * @notice Returns the total number of registered transactions.
     */
    function getTotalTransactions() external view returns (uint256) {
        return transactionIds.length;
    }

    /**
     * @notice Returns the transaction ID at a specific index.
     */
    function getTransactionIdAt(uint256 index) external view returns (string memory) {
        if (index >= transactionIds.length) {
            revert IndexOutOfBounds(index, transactionIds.length);
        }
        return transactionIds[index];
    }

    /**
     * @notice Returns all registered transaction IDs for local Explorer indexing.
     */
    function getAllTransactionIds() external view returns (string[] memory) {
        return transactionIds;
    }
}
